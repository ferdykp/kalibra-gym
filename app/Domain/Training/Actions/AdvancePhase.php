<?php

declare(strict_types=1);

namespace App\Domain\Training\Actions;

use App\Domain\Program\Actions\ReconcileProgram;
use App\Domain\Program\Queries\CandidateCatalog;
use App\Domain\Training\Rules\DeloadPolicy;
use App\Domain\Training\Rules\PhaseCalculator;
use App\Domain\Training\Rules\PhaseTransition;
use App\Models\Adjustment;
use App\Models\Offer;
use App\Models\Program;
use App\Models\ProgramExercise;

/** PHS-01..04, STR-07. Dijalankan setelah evaluasi sesi; fase baru berlaku di sesi berikutnya. */
final class AdvancePhase
{
    public function __construct(
        private PhaseCalculator $phases,
        private ReconcileProgram $reconcile,
        private PhaseTransition $transition,
        private CandidateCatalog $catalog,
        private DeloadPolicy $deload,
    ) {}

    public function handle(Program $program): Program
    {
        /** @var list<int> $boundaries */
        $boundaries = (array) $program->phase_boundaries;
        $new = $this->phases->phaseFor($program->counted_sessions, $boundaries);
        if ($new <= $program->current_phase) {
            return $program;
        }

        $before = $program->exercises()->where('status', 'active')->get()->mapWithKeys(fn (ProgramExercise $e) => [$e->id => ['weight' => $e->working_weight_kg, 'target_reps' => $e->target_reps]]);
        $program->update([
            'current_phase' => $new, 'graduated_at' => $new >= 4 ? ($program->graduated_at ?? now()) : $program->graduated_at,
            'deload_every' => $new >= 4 ? $this->deload->afterGraduation($program->deload_every) : $program->deload_every, // CYC-01
        ]);
        $program->load('user');
        $this->reconcile->handle($program);

        foreach ($program->exercises()->where('status', 'active')->get() as $pe) {
            $old = $before[$pe->id] ?? null;
            if ($old !== null && $old['target_reps'] !== $pe->target_reps && $pe->measure_type !== 'cardio') {
                Adjustment::create([
                    'user_id' => $program->user_id, 'program_id' => $program->id, 'program_exercise_id' => $pe->id, 'rule_id' => 'PHS-02', 'reason_code' => 'phase_retarget',
                    'before' => $old, 'after' => ['weight' => $pe->working_weight_kg, 'target_reps' => $pe->target_reps],
                    'message_params' => ['exercise_id' => $pe->exercise_id, 'phase' => $new], 'created_at' => now(),
                ]);
            }
        }

        Offer::where('program_id', $program->id)->where('type', 'phase_upgrade')->where('status', 'open')->update(['status' => 'expired']);
        $this->offerUpgrades($program, $new);

        return $program->refresh();
    }

    private function offerUpgrades(Program $program, int $phase): void
    {
        $user = $program->user;
        $views = collect($this->catalog->all());
        $active = $program->exercises()->where('status', 'active')->with('slot')->get();
        $assignments = [];
        $peBySlot = [];
        foreach ($active as $pe) {
            $view = $views->first(fn ($v) => $v->slotCode === $pe->slot->code && $v->exerciseId === $pe->exercise_id);
            if ($view !== null) {
                $assignments[$pe->slot->code] = $view;
                $peBySlot[$pe->slot->code] = $pe;
            }
        }
        $offers = $this->transition->upgradeOffers(
            $assignments, $views->all(), $user->equipment()->pluck('code')->all(),
            $user->exercisePreferences()->where('status', 'avoid')->pluck('exercise_id')->all(), $phase,
        );
        foreach ($offers as $o) {
            Offer::create([
                'user_id' => $program->user_id, 'program_id' => $program->id, 'type' => 'phase_upgrade',
                'program_exercise_id' => $peBySlot[$o->payload['slot']]->id, 'payload' => $o->payload, 'status' => 'open',
            ]);
        }
    }
}

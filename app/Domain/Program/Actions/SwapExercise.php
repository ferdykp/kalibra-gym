<?php

declare(strict_types=1);

namespace App\Domain\Program\Actions;

use App\Domain\Training\Data\CandidateView;
use App\Domain\Training\Data\MeasureType;
use App\Domain\Training\Rules\ExerciseSelector;
use App\Models\ProgramExercise;
use App\Models\SlotCandidate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** US-11, ADJ-04, GEN-05. Exercise baru wajib dikalibrasi (CAL-01). */
final class SwapExercise
{
    public function __construct(private ExerciseSelector $selector) {}

    /** @return Collection<int, SlotCandidate> kandidat slot yang sama yang lolos GEN-02, selain exercise sekarang */
    public function alternatives(ProgramExercise $pe): Collection
    {
        $user = $pe->program->user;
        $owned = $user->equipment()->pluck('code')->all();
        $avoided = $user->exercisePreferences()->where('status', 'avoid')->pluck('exercise_id')->all();
        $reqs = $this->requirements();

        return SlotCandidate::with('exercise.images')->where('movement_slot_id', $pe->movement_slot_id)->where('exercise_id', '!=', $pe->exercise_id)
            ->orderBy('priority')->get()
            ->filter(fn (SlotCandidate $c) => $this->selector->eligible(
                new CandidateView($c->exercise_id, '', $c->difficulty, $c->priority, $reqs[$c->exercise_id] ?? [], MeasureType::from($c->measure_type)),
                $owned, $avoided, $pe->program->current_phase,
            ))->values();
    }

    public function handle(ProgramExercise $pe, int $newExerciseId): ProgramExercise
    {
        $candidate = $this->alternatives($pe)->firstWhere('exercise_id', $newExerciseId)
            ?? throw new InvalidArgumentException('Exercise bukan alternatif yang diizinkan untuk slot ini');

        return DB::transaction(function () use ($pe, $candidate) {
            $new = $pe->replicate()->fill([
                'exercise_id' => $candidate->exercise_id, 'status' => 'active', 'replaced_by_id' => null,
                'assigned_phase' => $pe->program->current_phase,
                'measure_type' => $candidate->measure_type, 'load_type' => $candidate->load_type,
                'step_kg' => $candidate->default_step_kg, 'min_kg' => $candidate->min_kg, 'working_weight_kg' => null, 'calibrated_at' => null,
                'target_reps' => array_fill(0, $pe->sets, $pe->rep_min),
                'fail_streak' => 0, 'reset_count' => 0, 'post_reset_sessions_left' => 0, 'post_reset_fails' => 0,
                'heavy_first_set_streak' => 0, 'top_streak' => 0, 'hold_streak' => 0, 'stall_streak' => 0, 'best_weight_kg' => null,
            ]);
            $new->save();
            $pe->update(['status' => 'replaced', 'replaced_by_id' => $new->id]);

            return $new;
        });
    }

    /** @return array<int, list<list<string>>> */
    private function requirements(): array
    {
        $out = [];
        $rows = DB::table('exercise_equipment_requirements as r')->join('equipment as e', 'e.id', '=', 'r.equipment_id')
            ->orderBy('r.group_no')->get(['r.exercise_id', 'r.group_no', 'e.code']);
        foreach ($rows as $r) {
            $out[$r->exercise_id][$r->group_no][] = $r->code;
        }

        return array_map(fn (array $g) => array_values($g), $out);
    }
}

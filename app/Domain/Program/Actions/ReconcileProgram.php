<?php

declare(strict_types=1);

namespace App\Domain\Program\Actions;

use App\Domain\Program\Queries\CandidateCatalog;
use App\Domain\Training\Data\CandidateView;
use App\Domain\Training\Data\Goal;
use App\Domain\Training\Data\MeasureType;
use App\Domain\Training\Data\Params;
use App\Domain\Training\Data\PlanItem;
use App\Domain\Training\Data\SessionPlan;
use App\Domain\Training\Rules\DurationEstimator;
use App\Domain\Training\Rules\ExerciseSelector;
use App\Domain\Training\Rules\FocusPolicy;
use App\Domain\Training\Rules\PhaseParameters;
use App\Domain\Training\Rules\PhaseTransition;
use App\Models\MovementSlot;
use App\Models\Program;
use App\Models\ProgramExercise;
use App\Models\SlotCandidate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menyelaraskan exercise program dengan fase dan durasi (GEN-01..05, 3.5, DUR-02):
 * slot aktif per fase, parameter set/rentang/istirahat, pemangkasan, cardio.
 * Dipakai CreateProgram, AdvancePhase, dan UpdateSchedule supaya hanya ada satu jalur.
 */
final class ReconcileProgram
{
    public function __construct(
        private CandidateCatalog $catalog,
        private ExerciseSelector $selector,
        private PhaseParameters $params,
        private DurationEstimator $duration,
        private PhaseTransition $transition,
        private FocusPolicy $focus,
    ) {}

    public function handle(Program $program): void
    {
        $user = $program->user;
        $goal = Goal::from($program->goal);
        $phase = $program->current_phase;
        $owned = $user->equipment()->pluck('code')->all();
        $avoided = $user->exercisePreferences()->where('status', 'avoid')->pluck('exercise_id')->all();
        $bySlot = $this->catalog->bySlotCode();
        $rows = SlotCandidate::get()->groupBy(fn ($c) => $c->movement_slot_id.':'.$c->exercise_id);

        /** @var Collection<int, ProgramExercise> $existing */
        $existing = $program->exercises()->where('status', 'active')->get()->keyBy('movement_slot_id');
        $slots = MovementSlot::whereIn('split', [$program->split ?? 'full_body', 'any'])->where('min_phase', '<=', $phase)->orderBy('position')->get();

        // 1. Tentukan exercise per slot: yang sudah ada, atau pilihan selector untuk slot yang belum terisi.
        $wanted = []; // kode slot → ['slot'=>MovementSlot, 'pe'=>?ProgramExercise, 'view'=>CandidateView]
        foreach ($slots as $slot) {
            $pe = $existing[$slot->id] ?? null;
            $views = $bySlot[$slot->code] ?? [];
            $view = $pe
                ? collect($views)->firstWhere('exerciseId', $pe->exercise_id)
                : $this->selector->select($views, $owned, $avoided, $phase);
            if ($view !== null) {
                $wanted[$slot->code] = ['slot' => $slot, 'pe' => $pe, 'view' => $view];
            }
        }

        // FOC-02: set ekstra untuk gerakan di area fokus (sebelum pemangkasan durasi, jadi tetap muat di DUR-02).
        // profile() langsung dari DB: jangan mengisi relasi $user->profile dengan salinan basi (dipakai pemanggil sesudahnya)
        $focus = $this->focus->sanitize((array) ($user->profile()->first()->focus_areas ?? []));
        $primary = $focus === [] ? collect() : DB::table('exercise_muscle')->join('muscles', 'muscles.id', '=', 'exercise_muscle.muscle_id')
            ->whereIn('exercise_muscle.exercise_id', array_map(fn ($w) => $w['view']->exerciseId, $wanted))->where('exercise_muscle.role', 'primary')
            ->get(['exercise_muscle.exercise_id', 'muscles.code'])->groupBy('exercise_id')->map(fn ($rows) => $rows->pluck('code')->all());
        $baseSets = fn (Params $p, CandidateView $view) => $view->measureType === MeasureType::Cardio ? $p->sets
            : $this->focus->sets($p->sets, $primary[$view->exerciseId] ?? [], $focus, $phase);

        // 2. Rencana per jenis sesi, dipangkas ke durasi (DUR-02).
        $limit = $program->session_minutes * 60;
        $cardioGoal = isset($wanted['CARDIO']) ? $this->params->for($phase, 'A1', MeasureType::WeightReps, $goal)->cardioMinutes : 0;
        $keep = [];
        $setsFor = [];
        $cardio = null;
        foreach ($program->sessionTypes() as $type) {
            $items = [];
            foreach ($wanted as $code => $w) {
                if ($w['slot']->session_type !== $type) {
                    continue;
                }
                $p = $this->params->for($phase, $code, $w['view']->measureType, $goal);
                $items[] = new PlanItem(PhaseParameters::slotNo($code), $baseSets($p, $w['view']), $p->restSeconds, $p->warmupSets);
            }
            $fit = $this->duration->fit(new SessionPlan($items, $cardioGoal), $limit);
            foreach ($fit->plan->items as $i) {
                $keep[$type.$i->slotNo] = true;
                $setsFor[$type.$i->slotNo] = $i->sets;
            }
            $cardio = $cardio === null ? $fit->plan->cardioMinutes : min($cardio, $fit->plan->cardioMinutes);
        }

        // 3. Terapkan.
        foreach ($wanted as $code => $w) {
            $slot = $w['slot'];
            $pe = $w['pe'];
            $view = $w['view'];
            $isCardio = $code === 'CARDIO';
            $key = $slot->session_type.$slot->position;
            $keepIt = $isCardio ? $cardio > 0 : isset($keep[$key]);

            if (! $keepIt) {
                $pe?->update(['status' => 'replaced']); // dipangkas: tidak aktif lagi

                continue;
            }
            $p = $this->params->for($phase, $code, $view->measureType, $goal);
            $params = $isCardio ? new Params(1, $cardio, $cardio, 0, 0, $cardio) : new Params($setsFor[$key], $p->repMin, $p->repMax, $p->restSeconds, $p->warmupSets, $p->cardioMinutes);

            if ($pe === null) {
                $row = $rows[$slot->id.':'.$view->exerciseId]->first();
                $program->exercises()->create([
                    'movement_slot_id' => $slot->id, 'exercise_id' => $view->exerciseId, 'status' => 'active', 'assigned_phase' => $phase,
                    'measure_type' => $row->measure_type, 'load_type' => $row->load_type, 'step_kg' => $row->default_step_kg, 'min_kg' => $row->min_kg,
                    'sets' => $params->sets, 'rep_min' => $params->repMin, 'rep_max' => $params->repMax, 'rest_seconds' => $params->restSeconds,
                    'target_reps' => $isCardio ? [$cardio] : array_fill(0, $params->sets, $params->repMin),
                ]);

                continue;
            }
            $this->updateExisting($pe, $params, $isCardio);
        }
    }

    private function updateExisting(ProgramExercise $pe, Params $params, bool $isCardio): void
    {
        if ($isCardio) {
            $pe->update(['rep_min' => $params->repMin, 'rep_max' => $params->repMax, 'target_reps' => [$params->repMin]]);

            return;
        }
        $state = $pe->needsCalibration() ? $pe->toState()->with(['targetReps' => array_fill(0, count($pe->target_reps), $params->repMin)]) : $pe->toState();
        $new = $this->transition->retarget($state, $params);
        $pe->applyState($new);
        $pe->fill(['sets' => $params->sets, 'rest_seconds' => $params->restSeconds])->save();
    }
}

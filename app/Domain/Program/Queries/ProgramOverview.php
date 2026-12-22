<?php

declare(strict_types=1);

namespace App\Domain\Program\Queries;

use App\Domain\Training\Data\Goal;
use App\Domain\Training\Data\MeasureType;
use App\Domain\Training\Data\PlanItem;
use App\Domain\Training\Data\SessionPlan;
use App\Domain\Training\Rules\DurationEstimator;
use App\Domain\Training\Rules\PhaseParameters;
use App\Models\Program;
use App\Models\ProgramExercise;
use Illuminate\Support\Collection;

final class ProgramOverview
{
    public function __construct(private PhaseParameters $params, private DurationEstimator $duration) {}

    /** @return Collection<int, ProgramExercise> exercise aktif sesi A/B, urut slot; cardio terakhir */
    public function exercises(Program $program, string $type): Collection
    {
        return $program->exercises()->where('status', 'active')->with(['slot', 'exercise.images'])->get()
            ->filter(fn (ProgramExercise $e) => $e->slot->session_type === $type)
            ->sortBy(fn (ProgramExercise $e) => $e->slot->position)->values();
    }

    public function cardio(Program $program): ?ProgramExercise
    {
        return $program->exercises()->where('status', 'active')->whereHas('slot', fn ($q) => $q->where('code', 'CARDIO'))->with('exercise')->first();
    }

    public function plan(Program $program, string $type): SessionPlan
    {
        $goal = Goal::from($program->goal);
        $items = $this->exercises($program, $type)->map(fn (ProgramExercise $e) => new PlanItem(
            $e->slot->position,
            $e->sets,
            $e->rest_seconds,
            $this->params->for($program->current_phase, $e->slot->code, MeasureType::from($e->measure_type), $goal)->warmupSets,
        ))->all();

        return new SessionPlan($items, (int) ($this->cardio($program)?->target_reps[0] ?? 0));
    }

    public function estimateSeconds(Program $program, string $type): int
    {
        return $this->duration->estimate($this->plan($program, $type));
    }

    /**
     * @return array{phase: int, in_phase: int, phase_total: int, overall: int, overall_total: int, week: int}
     */
    public function journey(Program $program): array
    {
        /** @var list<int> $b */
        $b = (array) $program->phase_boundaries;
        $last = $b[array_key_last($b)];
        $phase = $program->current_phase;
        $start = $phase > 1 ? $b[$phase - 2] : 0;
        $end = $b[$phase - 1] ?? $last;

        return [
            'phase' => $phase,
            'in_phase' => max(0, min($program->counted_sessions - $start, $end - $start)),
            'phase_total' => $end - $start,
            'overall' => min($program->counted_sessions, $last),
            'overall_total' => $last,
            // "Minggu ke-" dari sesi yang dihitung (bukan kalender), supaya sejalan dengan fase (STR-04)
            'week' => min(12, intdiv($program->counted_sessions, max(1, $program->days_per_week)) + 1),
        ];
    }
}

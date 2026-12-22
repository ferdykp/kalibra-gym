<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Training\Data\ExerciseState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<int, int> $target_reps
 * @property float|null $working_weight_kg
 * @property float|null $step_kg
 * @property float|null $min_kg
 * @property float|null $best_weight_kg
 */
class ProgramExercise extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'target_reps' => 'array', 'calibrated_at' => 'datetime',
            'working_weight_kg' => 'float', 'step_kg' => 'float', 'min_kg' => 'float', 'best_weight_kg' => 'float',
        ];
    }

    /** @return BelongsTo<Program, $this> */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /** @return BelongsTo<Exercise, $this> */
    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    /** @return BelongsTo<MovementSlot, $this> */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(MovementSlot::class, 'movement_slot_id');
    }

    public function needsCalibration(): bool
    {
        return $this->measure_type === 'weight_reps' && $this->working_weight_kg === null;
    }

    public function toState(): ExerciseState
    {
        return ExerciseState::fromArray([
            'measure_type' => $this->measure_type, 'weight_kg' => $this->working_weight_kg, 'step_kg' => $this->step_kg, 'min_kg' => $this->min_kg,
            'rep_min' => $this->rep_min, 'rep_max' => $this->rep_max, 'target_reps' => $this->target_reps,
            'fail_streak' => $this->fail_streak, 'hold_streak' => $this->hold_streak, 'stall_streak' => $this->stall_streak,
            'heavy_first_set_streak' => $this->heavy_first_set_streak, 'top_streak' => $this->top_streak,
            'post_reset_sessions_left' => $this->post_reset_sessions_left, 'post_reset_fails' => $this->post_reset_fails, 'reset_count' => $this->reset_count,
        ]);
    }

    public function applyState(ExerciseState $s): void
    {
        $this->fill([
            'working_weight_kg' => $s->weightKg, 'target_reps' => $s->targetReps, 'rep_min' => $s->repMin, 'rep_max' => $s->repMax,
            'fail_streak' => $s->failStreak, 'hold_streak' => $s->holdStreak, 'stall_streak' => $s->stallStreak,
            'heavy_first_set_streak' => $s->heavyFirstSetStreak, 'top_streak' => $s->topStreak,
            'post_reset_sessions_left' => $s->postResetSessionsLeft, 'post_reset_fails' => $s->postResetFails, 'reset_count' => $s->resetCount,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property array<int, int> $target_reps
 * @property array<int, int>|null $performed_reps
 * @property float|null $performed_weight_kg
 */
class SessionExercise extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'target_reps' => 'array', 'performed_reps' => 'array', 'needs_calibration' => 'bool', 'is_pr' => 'bool',
            'target_weight_kg' => 'float', 'calibrated_weight_kg' => 'float', 'performed_weight_kg' => 'float',
        ];
    }

    /** Beban kerja terakhir pengguna untuk exercise ini dari sesi mana pun (program atau bebas). */
    public static function lastPerformedWeight(int $userId, int $exerciseId): ?float
    {
        $w = self::where('session_exercises.user_id', $userId)->where('session_exercises.exercise_id', $exerciseId)->whereNotNull('performed_weight_kg')
            ->join('workout_sessions', 'workout_sessions.id', '=', 'session_exercises.workout_session_id')
            ->orderByDesc('workout_sessions.started_at')->value('performed_weight_kg');

        return $w === null ? null : (float) $w;
    }

    /** @return HasMany<SetLog, $this> */
    public function sets(): HasMany
    {
        return $this->hasMany(SetLog::class)->orderBy('kind')->orderBy('set_no');
    }

    /** @return BelongsTo<WorkoutSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(WorkoutSession::class, 'workout_session_id');
    }

    /** @return BelongsTo<Exercise, $this> */
    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    /** @return BelongsTo<ProgramExercise, $this> */
    public function programExercise(): BelongsTo
    {
        return $this->belongsTo(ProgramExercise::class);
    }
}

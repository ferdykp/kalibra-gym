<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

final readonly class ExerciseState
{
    /** @param list<int> $targetReps */
    public function __construct(
        public MeasureType $measureType,
        public ?float $weightKg,
        public ?float $stepKg,
        public ?float $minKg,
        public int $repMin,
        public int $repMax,
        public array $targetReps,
        public int $failStreak = 0,
        public int $holdStreak = 0,
        public int $stallStreak = 0,
        public int $heavyFirstSetStreak = 0,
        public int $topStreak = 0,
        public int $postResetSessionsLeft = 0,
        public int $postResetFails = 0,
        public int $resetCount = 0,
    ) {}

    /** @param array<string, mixed> $a kunci snake_case seperti di fixture / kolom program_exercises */
    public static function fromArray(array $a): self
    {
        return new self(
            MeasureType::from($a['measure_type'] ?? 'weight_reps'),
            isset($a['weight_kg']) ? (float) $a['weight_kg'] : null,
            isset($a['step_kg']) ? (float) $a['step_kg'] : null,
            isset($a['min_kg']) ? (float) $a['min_kg'] : null,
            (int) $a['rep_min'],
            (int) $a['rep_max'],
            array_map('intval', $a['target_reps']),
            (int) ($a['fail_streak'] ?? 0),
            (int) ($a['hold_streak'] ?? 0),
            (int) ($a['stall_streak'] ?? 0),
            (int) ($a['heavy_first_set_streak'] ?? 0),
            (int) ($a['top_streak'] ?? 0),
            (int) ($a['post_reset_sessions_left'] ?? 0),
            (int) ($a['post_reset_fails'] ?? 0),
            (int) ($a['reset_count'] ?? 0),
        );
    }

    /**
     * Salinan dengan sebagian field diganti (nama property camelCase).
     *
     * @param  array<string, mixed>  $changes
     */
    public function with(array $changes): self
    {
        return new self(...array_merge(get_object_vars($this), $changes));
    }
}

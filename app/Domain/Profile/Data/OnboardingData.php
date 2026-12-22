<?php

declare(strict_types=1);

namespace App\Domain\Profile\Data;

final readonly class OnboardingData
{
    /**
     * @param  list<int>  $equipmentIds
     * @param  list<int>  $avoidExerciseIds
     * @param  list<int>  $trainingDays  hari ISO 1..7 (hanya untuk tampilan jadwal)
     */
    public function __construct(
        public string $goal,
        public int $requestedDays,
        public int $sessionMinutes,
        public array $equipmentIds,
        public array $avoidExerciseIds = [],
        public ?int $birthYear = null,
        public ?int $heightCm = null,
        public ?float $weightKg = null,
        public array $trainingDays = [],
        public string $experience = 'none',
        public ?string $splitPreference = null,
    ) {}
}

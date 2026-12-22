<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

final readonly class CandidateView
{
    /** @param list<list<string>> $requirements grup AND; di dalam grup cukup salah satu (OR) */
    public function __construct(
        public int $exerciseId,
        public string $slotCode,
        public int $difficulty,
        public int $priority,
        public array $requirements,
        public MeasureType $measureType = MeasureType::WeightReps,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

final readonly class CalibrationStep
{
    public function __construct(
        public bool $done,
        public ?float $nextWeightKg,
        public ?float $workingWeightKg,
        public bool $stopped,
        public string $reason,
    ) {}
}

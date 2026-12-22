<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

final readonly class PlanItem
{
    public function __construct(
        public int $slotNo,
        public int $sets,
        public int $restSeconds,
        public int $warmupSets = 0,
    ) {}
}

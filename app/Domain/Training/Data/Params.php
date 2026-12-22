<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

final readonly class Params
{
    public function __construct(
        public int $sets,
        public int $repMin,
        public int $repMax,
        public int $restSeconds,
        public int $warmupSets,
        public int $cardioMinutes,
    ) {}
}

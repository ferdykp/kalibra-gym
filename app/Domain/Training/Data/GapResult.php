<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

final readonly class GapResult
{
    /** @param 'none'|'small'|'large' $policy */
    public function __construct(
        public string $policy,
        public ExerciseState $state,
        public int $gapDays = 0,
        public bool $usePhase1Params = false,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

final readonly class FitResult
{
    public function __construct(public SessionPlan $plan, public int $estimatedSeconds, public bool $fits) {}
}

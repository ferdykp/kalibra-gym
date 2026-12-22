<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

final readonly class SessionPlan
{
    /** @param list<PlanItem> $items */
    public function __construct(public array $items, public int $cardioMinutes = 0) {}
}

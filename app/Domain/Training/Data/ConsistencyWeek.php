<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

use Carbon\CarbonImmutable;

final readonly class ConsistencyWeek
{
    public function __construct(public CarbonImmutable $start, public int $planned, public int $counted, public bool $full) {}
}

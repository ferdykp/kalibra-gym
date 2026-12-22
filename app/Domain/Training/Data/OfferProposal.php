<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

/** type: swap_after_reset | phase_upgrade | bodyweight_upgrade | frequency_down (07 §2.6) */
final readonly class OfferProposal
{
    /** @param array<string, mixed> $payload */
    public function __construct(public string $type, public array $payload = []) {}
}

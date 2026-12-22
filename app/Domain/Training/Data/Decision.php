<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

final readonly class Decision
{
    /**
     * @param  list<string>  $ruleIds
     * @param  array<string, mixed>  $messageParams
     */
    public function __construct(
        public ExerciseState $state,
        public array $ruleIds,
        public ReasonCode $reasonCode,
        public array $messageParams = [],
        public ?OfferProposal $offer = null,
        public bool $failed = false,
    ) {}

    /** @param array<string, mixed> $changes */
    public function with(array $changes): self
    {
        return new self(...array_merge(get_object_vars($this), $changes));
    }
}

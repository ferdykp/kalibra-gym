<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

final readonly class ShapeResult
{
    /**
     * @param  list<string>  $suggestedEquipment
     * @param  list<string>  $emptySlots
     */
    public function __construct(
        public bool $ok,
        public ?string $error = null,
        public array $suggestedEquipment = [],
        public array $emptySlots = [],
    ) {}
}

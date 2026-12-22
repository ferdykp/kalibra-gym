<?php

declare(strict_types=1);

namespace App\Domain\Program;

use RuntimeException;

final class InsufficientEquipment extends RuntimeException
{
    /**
     * @param  list<string>  $emptySlots
     * @param  list<string>  $suggestedEquipment  kode equipment
     */
    public function __construct(public readonly array $emptySlots, public readonly array $suggestedEquipment)
    {
        parent::__construct('insufficient_equipment');
    }
}

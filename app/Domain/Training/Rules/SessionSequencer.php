<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

final class SessionSequencer
{
    /** STR-02: A, B, A, B, … */
    public function typeFor(int $sequenceNo): string
    {
        return $sequenceNo % 2 === 1 ? 'A' : 'B';
    }
}

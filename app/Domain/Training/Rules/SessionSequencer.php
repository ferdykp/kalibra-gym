<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

final class SessionSequencer
{
    /** STR-03 (+EXP-05): jenis sesi bergantian berurutan A → B (→ C) menurut nomor urut sesi. */
    public function typeFor(int $sequenceNo, int $types = 2): string
    {
        return chr(ord('A') + (max(1, $sequenceNo) - 1) % max(1, $types));
    }
}

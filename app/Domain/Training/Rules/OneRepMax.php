<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

/**
 * PRG-10 dan KNW-01 (docs/02 §3.11, §3.15): Epley `1RM = beban × (1 + rep/30)` dan kebalikannya.
 */
final class OneRepMax
{
    public function __construct(private WeightRounder $rounder) {}

    public function epley(float $weight, int $reps): float
    {
        return $reps <= 1 ? $weight : $weight * (1 + $reps / 30);
    }

    /** KNW-01: beban kerja untuk `targetReps` dari set yang diketahui, dibulatkan ke bawah ke step (≥ minimum). */
    public function workingWeight(float $weight, int $reps, int $targetReps, float $step, float $min): float
    {
        return $this->rounder->roundDown($this->epley($weight, $reps) / (1 + $targetReps / 30), $step, $min);
    }
}

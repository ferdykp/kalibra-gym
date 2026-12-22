<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

/** CAL-10: bulatkan ke bawah ke kelipatan step dari beban minimum, minimal sebesar minimum. */
final class WeightRounder
{
    public function roundDown(float $kg, float $step, float $min): float
    {
        if ($step <= 0 || $kg <= $min) {
            return $min;
        }
        $steps = (int) floor(($kg - $min) / $step + 1e-9);

        return round($min + $steps * $step, 2);
    }
}

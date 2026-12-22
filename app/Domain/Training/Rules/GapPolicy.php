<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

use App\Domain\Training\Data\ExerciseState;
use App\Domain\Training\Data\GapResult;
use App\Domain\Training\Data\TrainingConfig;
use Carbon\CarbonImmutable;

/** ADJ-06, ADJ-07, ADJ-10. Tanggal sudah dalam zona waktu pengguna. */
final class GapPolicy
{
    public function __construct(private TrainingConfig $config, private WeightRounder $rounder = new WeightRounder) {}

    public function apply(ExerciseState $s, ?CarbonImmutable $lastFinished, CarbonImmutable $today): GapResult
    {
        if ($lastFinished === null) {
            return new GapResult('none', $s);
        }
        $days = (int) $lastFinished->startOfDay()->diffInDays($today->startOfDay(), false);

        if ($days >= $this->config->int('gap.large_days')) {
            $weight = $this->weight($s, fn (float $w) => $w * (1 - $this->config->float('gap.large_drop_pct')));

            return new GapResult('large', $s->with(['weightKg' => $weight, 'targetReps' => array_fill(0, count($s->targetReps), $s->repMin)]), $days, true);
        }
        if ($days >= $this->config->int('gap.small_days')) {
            return new GapResult('small', $s->with(['weightKg' => $this->weight($s, fn (float $w) => $w - ($s->stepKg ?? 0))]), $days);
        }

        return new GapResult('none', $s, $days);
    }

    /** @param callable(float): float $f */
    private function weight(ExerciseState $s, callable $f): ?float
    {
        if ($s->weightKg === null) {
            return null;
        }

        return $this->rounder->roundDown($f($s->weightKg), $s->stepKg ?? 1, $s->minKg ?? 0);
    }
}

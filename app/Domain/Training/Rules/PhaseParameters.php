<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

use App\Domain\Training\Data\Goal;
use App\Domain\Training\Data\MeasureType;
use App\Domain\Training\Data\Params;
use App\Domain\Training\Data\TrainingConfig;

/** 3.5 dan 3.7 */
final class PhaseParameters
{
    public function __construct(private TrainingConfig $config) {}

    public static function slotNo(string $slotCode): int
    {
        return (int) substr($slotCode, 1);
    }

    public function for(int $phase, string $slotCode, MeasureType $m, Goal $g): Params
    {
        $p = $this->config->get("phase_params.{$phase}");
        $slot = self::slotNo($slotCode);
        $main = $slot <= 3;

        $sets = $main ? $p['main_sets'] : ($p['other_sets'][$slot] ?? 2);
        $rest = $main ? $p['rest_main'] : $p['rest_other'];
        [$min, $max] = $p['rep_range'];
        if ($m === MeasureType::BodyweightReps || $m === MeasureType::Time) {
            [$min, $max] = $this->config->get("measure_ranges.{$m->value}");
        } elseif ($g === Goal::Strength && $main && $phase >= 3) {
            [$min, $max] = $this->config->get('strength_rep_range');
        }
        $warmup = ($slot === 1 && $m === MeasureType::WeightReps) ? $p['warmup_sets'] : 0;
        $cardio = $this->config->get("cardio_minutes.{$g->value}")[$phase >= 2 ? 1 : 0];

        return new Params($sets, $min, $max, $rest, $warmup, $cardio);
    }
}

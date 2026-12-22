<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

use App\Domain\Training\Data\CalibrationStep;
use App\Domain\Training\Data\Discomfort;
use App\Domain\Training\Data\Reserve;
use App\Domain\Training\Data\TrainingConfig;
use InvalidArgumentException;

/** CAL-03..08 */
final class CalibrationEngine
{
    public function __construct(private TrainingConfig $config, private WeightRounder $rounder = new WeightRounder) {}

    public function decide(int $attemptNo, float $weight, float $step, float $min, ?Reserve $answer, int $completedReps, Discomfort $d): CalibrationStep
    {
        if ($d !== Discomfort::None) { // ADJ-04 / ADJ-05 ditangani pemanggil
            return new CalibrationStep(true, null, null, true, $d->value);
        }
        if ($completedReps < $this->config->int('calibration.attempt_reps')) {
            return $this->finish($weight - 2 * $step, $step, $min, 'incomplete');
        }
        $answer ?? throw new InvalidArgumentException('Jawaban kalibrasi wajib diisi');

        return match ($answer) {
            Reserve::TwoThree => $this->finish($weight - $step, $step, $min, 'found'),
            Reserve::ZeroOne => $this->finish($weight - 2 * $step, $step, $min, 'found_heavy'),
            Reserve::FourPlus, Reserve::SixPlus => $attemptNo >= $this->config->int('calibration.max_attempts')
                ? new CalibrationStep(true, null, $weight, false, 'max_attempts')
                : new CalibrationStep(false, round($weight + ($answer === Reserve::SixPlus ? 2 : 1) * $step, 2), null, false, 'increase'),
        };
    }

    private function finish(float $weight, float $step, float $min, string $reason): CalibrationStep
    {
        return new CalibrationStep(true, null, $this->rounder->roundDown($weight, $step, $min), false, $reason);
    }
}

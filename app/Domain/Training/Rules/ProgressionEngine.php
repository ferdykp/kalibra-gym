<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

use App\Domain\Training\Data\Decision;
use App\Domain\Training\Data\Discomfort;
use App\Domain\Training\Data\ExerciseState;
use App\Domain\Training\Data\LoggedSet;
use App\Domain\Training\Data\MeasureType;
use App\Domain\Training\Data\OfferProposal;
use App\Domain\Training\Data\ReasonCode;
use App\Domain\Training\Data\Reserve;
use App\Domain\Training\Data\TrainingConfig;

/** PRG-01..PRG-15 (02 §5). Aturan pertama yang cocok dipakai. */
final class ProgressionEngine
{
    public function __construct(private TrainingConfig $config) {}

    /** @param list<LoggedSet> $sets set kerja saja (bukan pemanasan/kalibrasi) */
    public function evaluate(ExerciseState $s, array $sets, int $phase, bool $firstAfterGap): Decision
    {
        // PRG-01
        if ($sets === [] || $this->any($sets, fn (LoggedSet $x) => $x->discomfort === Discomfort::Pain)) {
            return new Decision($s, ['PRG-01'], ReasonCode::NotEvaluated);
        }

        // PRG-09: baseline streak direset kecuali PRG-03 (fail) dan PRG-06 (hold)
        $base = $s->with(['failStreak' => 0, 'holdStreak' => 0]);

        // PRG-02
        if ($this->any($sets, fn (LoggedSet $x) => $x->techniqueFlag)) {
            return new Decision($base, ['PRG-02'], ReasonCode::TechniqueHold);
        }

        // PRG-03
        if ($this->any($sets, fn (LoggedSet $x) => $x->reps < $s->repMin)) {
            $fail = $firstAfterGap ? $s->failStreak : $s->failStreak + 1; // ADJ-10
            $state = $s->with(['failStreak' => $fail, 'holdStreak' => 0]);

            return new Decision($state, ['PRG-03'], ReasonCode::BelowRange, ['rep_min' => $s->repMin], failed: ! $firstAfterGap);
        }

        $reps = array_map(fn (LoggedSet $x) => min($x->reps, $s->repMax), $sets); // PRG-10
        $last = $sets[array_key_last($sets)];
        $allTop = count($sets) >= count($s->targetReps) && min($reps) >= $s->repMax;
        $weighted = $s->measureType === MeasureType::WeightReps;

        if ($weighted && $allTop) {
            $allFour = ! $this->any($sets, fn (LoggedSet $x) => $x->reserve !== Reserve::FourPlus);
            // PRG-04
            if ($last->reserve !== Reserve::ZeroOne && ($phase >= 2 || $allFour)) {
                $weight = round(($s->weightKg ?? 0) + ($s->stepKg ?? 0), 2);
                $state = $base->with(['weightKg' => $weight, 'targetReps' => array_fill(0, count($s->targetReps), $s->repMin), 'stallStreak' => 0]);

                return new Decision($state, ['PRG-04'], ReasonCode::WeightUp, ['weight' => $weight, 'rep_max' => $s->repMax]);
            }
            // PRG-05
            if ($phase === 1) {
                return new Decision($base, ['PRG-05'], ReasonCode::Phase1Hold);
            }
        }

        // PRG-13: bodyweight/time di batas atas
        if (! $weighted && $allTop && $last->reserve !== Reserve::ZeroOne) {
            $top = $s->topStreak + 1;
            $offer = $s->measureType === MeasureType::BodyweightReps && $top >= $this->config->int('progression.top_streak_offer');
            $state = $base->with(['topStreak' => $offer ? 0 : $top, 'stallStreak' => 0]);

            return new Decision($state, ['PRG-12', 'PRG-13'], $offer ? ReasonCode::BodyweightUpgrade : ReasonCode::RepsUp, [], $offer ? new OfferProposal('bodyweight_upgrade') : null);
        }
        $base = $base->with(['topStreak' => 0]);

        $reached = false;
        foreach ($s->targetReps as $i => $target) {
            $reached = $reached || (isset($reps[$i]) && $reps[$i] >= $target);
        }
        $stall = $reached ? 0 : $s->stallStreak + 1; // PRG-15

        // PRG-06
        if ($last->reserve === Reserve::ZeroOne && $s->holdStreak < $this->config->int('progression.max_consecutive_holds')) {
            return new Decision($base->with(['holdStreak' => $s->holdStreak + 1, 'stallStreak' => $stall]), ['PRG-06'], ReasonCode::EffortHold);
        }

        // PRG-07 (PRG-12 untuk bodyweight/time)
        $inc = match ($s->measureType) {
            MeasureType::Time => $this->config->int('progression.time_step'),
            MeasureType::BodyweightReps => $this->config->int('progression.bodyweight_step'),
            default => 1,
        };
        $targets = [];
        foreach ($s->targetReps as $i => $target) {
            $targets[] = isset($reps[$i]) && $reps[$i] >= $target ? min($s->repMax, $reps[$i] + $inc) : $target;
        }

        return new Decision(
            $base->with(['targetReps' => $targets, 'stallStreak' => $stall]),
            [$weighted ? 'PRG-07' : 'PRG-12'],
            ReasonCode::RepsUp,
            ['weight' => $s->weightKg],
        );
    }

    /** @param list<LoggedSet> $sets */
    private function any(array $sets, callable $f): bool
    {
        return array_filter($sets, $f) !== [];
    }
}

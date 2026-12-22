<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

use App\Domain\Training\Data\Decision;
use App\Domain\Training\Data\LoggedSet;
use App\Domain\Training\Data\OfferProposal;
use App\Domain\Training\Data\ReasonCode;
use App\Domain\Training\Data\Reserve;
use App\Domain\Training\Data\TrainingConfig;

/** ADJ-01..03, ADJ-13. Urutan (ADJ-09): ADJ-01 → ADJ-13 → ADJ-02 → ADJ-03; satu reset menghentikan sisanya. */
final class AdjustmentEngine
{
    public function __construct(private TrainingConfig $config, private WeightRounder $rounder = new WeightRounder) {}

    /** @param list<LoggedSet> $sets */
    public function apply(Decision $d, array $sets, int $phase): Decision
    {
        if ($d->reasonCode === ReasonCode::NotEvaluated) {
            return $d;
        }
        $s = $d->state;
        $c = $this->config;

        if ($s->failStreak >= $c->int('progression.fail_streak_reset')) {
            return $this->reset($d, 'ADJ-01', ReasonCode::Reset);
        }
        if ($s->stallStreak >= $c->int('progression.stall_reset')) {
            return $this->reset($d, 'ADJ-13', ReasonCode::StallReset);
        }

        $rules = $d->ruleIds;
        $reason = $d->reasonCode;
        $params = $d->messageParams;
        $offer = $d->offer;

        // ADJ-02: jendela pasca-reset
        if ($s->postResetSessionsLeft > 0) {
            $left = $s->postResetSessionsLeft - 1;
            $fails = $s->postResetFails + ($d->failed ? 1 : 0);
            if ($fails >= $c->int('progression.post_reset_fails')) {
                $offer = new OfferProposal('swap_after_reset');
                $rules[] = 'ADJ-02';
                $left = 0;
            }
            $s = $s->with(['postResetSessionsLeft' => $left, 'postResetFails' => $left === 0 ? 0 : $fails]);
        }

        // ADJ-03: set kerja pertama 0_1 di dua sesi berturut-turut
        $first = $sets[0] ?? null;
        $heavy = $first !== null && $first->reserve === Reserve::ZeroOne ? $s->heavyFirstSetStreak + 1 : 0;
        if ($first !== null && $s->weightKg !== null && $heavy >= $c->int('progression.heavy_first_set_streak')) {
            $weight = $this->rounder->roundDown($s->weightKg - ($s->stepKg ?? 0), $s->stepKg ?? 1, $s->minKg ?? 0);
            $s = $s->with(['weightKg' => $weight, 'heavyFirstSetStreak' => 0]);
            $rules[] = 'ADJ-03';
            $reason = ReasonCode::TooHeavy;
            $params = ['weight' => $weight];
        } else {
            $s = $s->with(['heavyFirstSetStreak' => $heavy]);
        }

        return new Decision($s, $rules, $reason, $params, $offer, $d->failed);
    }

    private function reset(Decision $d, string $ruleId, ReasonCode $reason): Decision
    {
        $s = $d->state;
        $weight = $s->weightKg;
        if ($weight !== null) {
            $step = $s->stepKg ?? 1;
            $min = $s->minKg ?? 0;
            $weight = min(
                $this->rounder->roundDown($weight * (1 - $this->config->float('progression.reset_drop_pct')), $step, $min),
                $this->rounder->roundDown($weight - $step, $step, $min), // minimal turun 1 step
            );
        }
        $state = $s->with([
            'weightKg' => $weight,
            'targetReps' => array_fill(0, count($s->targetReps), $s->repMin),
            'failStreak' => 0, 'stallStreak' => 0, 'holdStreak' => 0, 'heavyFirstSetStreak' => 0,
            'resetCount' => $s->resetCount + 1,
            'postResetSessionsLeft' => $this->config->int('progression.post_reset_window'),
            'postResetFails' => 0,
        ]);

        return new Decision($state, [...$d->ruleIds, $ruleId], $reason, ['weight' => $weight], null, $d->failed);
    }
}

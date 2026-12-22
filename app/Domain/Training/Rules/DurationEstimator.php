<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

use App\Domain\Training\Data\FitResult;
use App\Domain\Training\Data\PlanItem;
use App\Domain\Training\Data\SessionPlan;
use App\Domain\Training\Data\TrainingConfig;

/** DUR-01..03 */
final class DurationEstimator
{
    public function __construct(private TrainingConfig $config) {}

    public function estimate(SessionPlan $plan): int
    {
        $c = $this->config;
        $total = $c->int('duration.base_seconds') + $plan->cardioMinutes * 60;
        foreach ($plan->items as $i) {
            $total += $i->sets * ($c->int('duration.work_seconds_per_set') + $i->restSeconds)
                + $i->warmupSets * $c->int('duration.warmup_set_seconds')
                + $c->int('duration.transition_seconds');
        }

        return $total;
    }

    /** Pangkas berurutan sampai muat; slot 1–3 tidak pernah dipangkas (DUR-03). */
    public function fit(SessionPlan $plan, int $limitSeconds): FitResult
    {
        $steps = [
            fn (SessionPlan $p) => $this->removeSlot($p, $this->config->int('duration.trim_remove_first')),
            fn (SessionPlan $p) => $this->reduceSet($p, $this->config->int('duration.trim_reduce_set')),
            fn (SessionPlan $p) => $this->removeSlot($p, $this->config->int('duration.trim_remove_second')),
            fn (SessionPlan $p) => new SessionPlan($p->items, 0),
        ];
        foreach ($steps as $step) {
            if ($this->estimate($plan) <= $limitSeconds) {
                break;
            }
            $plan = $step($plan);
        }
        $seconds = $this->estimate($plan);

        return new FitResult($plan, $seconds, $seconds <= $limitSeconds);
    }

    private function removeSlot(SessionPlan $p, int $slotNo): SessionPlan
    {
        return new SessionPlan(array_values(array_filter($p->items, fn (PlanItem $i) => $i->slotNo !== $slotNo)), $p->cardioMinutes);
    }

    private function reduceSet(SessionPlan $p, int $slotNo): SessionPlan
    {
        return new SessionPlan(array_map(
            fn (PlanItem $i) => $i->slotNo === $slotNo && $i->sets > 1 ? new PlanItem($i->slotNo, $i->sets - 1, $i->restSeconds, $i->warmupSets) : $i,
            $p->items,
        ), $p->cardioMinutes);
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

use App\Domain\Training\Data\CandidateView;
use App\Domain\Training\Data\TrainingConfig;

/** GEN-01..03 */
final class ExerciseSelector
{
    public function __construct(private TrainingConfig $config) {}

    /**
     * @param  list<CandidateView>  $candidates  kandidat satu slot
     * @param  list<string>  $ownedEquipment  kode equipment pengguna
     * @param  list<int>  $avoidedIds
     */
    public function select(array $candidates, array $ownedEquipment, array $avoidedIds, int $phase): ?CandidateView
    {
        $eligible = array_filter($candidates, fn (CandidateView $c) => $this->eligible($c, $ownedEquipment, $avoidedIds, $phase));
        usort($eligible, fn (CandidateView $a, CandidateView $b) => [$a->priority, $a->difficulty, $a->exerciseId] <=> [$b->priority, $b->difficulty, $b->exerciseId]);

        return $eligible[0] ?? null;
    }

    /**
     * @param  list<string>  $owned
     * @param  list<int>  $avoided
     */
    public function eligible(CandidateView $c, array $owned, array $avoided, int $phase): bool
    {
        if (in_array($c->exerciseId, $avoided, true) || $c->difficulty > $this->config->int("phase.max_difficulty.{$phase}")) {
            return false;
        }
        foreach ($c->requirements as $group) {
            if (array_intersect($group, $owned) === []) {
                return false;
            }
        }

        return true;
    }
}

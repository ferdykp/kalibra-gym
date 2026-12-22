<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

use App\Domain\Training\Data\CandidateView;
use App\Domain\Training\Data\ExerciseState;
use App\Domain\Training\Data\MeasureType;
use App\Domain\Training\Data\OfferProposal;
use App\Domain\Training\Data\Params;

/** PHS-02..04 */
final class PhaseTransition
{
    public function __construct(private ExerciseSelector $selector) {}

    /** PHS-02 (+ PRG-11 untuk set tambahan). */
    public function retarget(ExerciseState $s, Params $new): ExerciseState
    {
        $targets = [];
        for ($i = 0; $i < $new->sets; $i++) {
            $old = $s->targetReps[$i] ?? ($s->targetReps[array_key_last($s->targetReps)] ?? $new->repMin);
            $targets[] = max($new->repMin, min($new->repMax, $old));
        }

        return $s->with(['repMin' => $new->repMin, 'repMax' => $new->repMax, 'targetReps' => $targets]);
    }

    /**
     * PHS-03/04. Maksimal 2 penawaran; slot 1–3 saja; urut nomor slot lalu A sebelum B.
     *
     * @param  array<string, CandidateView>  $assignments  kode slot → exercise sekarang
     * @param  list<CandidateView>  $candidates  semua kandidat
     * @param  list<string>  $owned
     * @param  list<int>  $avoided
     * @return list<OfferProposal>
     */
    public function upgradeOffers(array $assignments, array $candidates, array $owned, array $avoided, int $newPhase): array
    {
        if ($newPhase >= 4) {
            return [];
        }
        uksort($assignments, fn (string $a, string $b) => [PhaseParameters::slotNo($a), $a[0]] <=> [PhaseParameters::slotNo($b), $b[0]]);

        $offers = [];
        foreach ($assignments as $code => $current) {
            if (PhaseParameters::slotNo($code) > 3 || count($offers) >= 2) {
                continue;
            }
            $options = array_filter($candidates, fn (CandidateView $c) => $c->slotCode === $code
                && $c->difficulty === $current->difficulty + 1
                && ! ($c->measureType === MeasureType::BodyweightReps && $current->measureType === MeasureType::WeightReps)
                && $this->selector->eligible($c, $owned, $avoided, $newPhase));
            usort($options, fn (CandidateView $a, CandidateView $b) => [$a->priority, $a->exerciseId] <=> [$b->priority, $b->exerciseId]);
            if ($options !== []) {
                $offers[] = new OfferProposal('phase_upgrade', ['slot' => $code, 'from' => $current->exerciseId, 'to' => $options[0]->exerciseId]);
            }
        }

        return $offers;
    }
}

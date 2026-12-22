<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

use App\Domain\Training\Data\CandidateView;
use App\Domain\Training\Data\ShapeResult;

/** GEN-04: program dibuat selama tiap jenis sesi punya ≥3 slot terisi (slot 1–6, tanpa cardio). */
final class ProgramShape
{
    public const MIN_FILLED = 3;

    /**
     * @param  array<string, ?CandidateView>  $selectionPerSlot  kunci kode slot (A1…B6)
     * @param  array<string, list<CandidateView>>  $candidatesBySlot  untuk saran equipment
     * @param  list<string>  $types  awalan kode slot per jenis sesi (full body A/B, upper/lower U/L)
     */
    public function validate(array $selectionPerSlot, array $candidatesBySlot = [], array $types = ['A', 'B']): ShapeResult
    {
        $empty = [];
        $failed = false;
        foreach ($types as $type) {
            $filled = 0;
            foreach ($selectionPerSlot as $code => $candidate) {
                if (! str_starts_with($code, $type)) {
                    continue;
                }
                $candidate === null ? $empty[] = $code : $filled++;
            }
            $failed = $failed || $filled < self::MIN_FILLED;
        }
        if (! $failed) {
            return new ShapeResult(true, null, [], $empty);
        }

        $suggest = [];
        foreach ($empty as $code) {
            $easiest = $candidatesBySlot[$code] ?? [];
            usort($easiest, fn (CandidateView $a, CandidateView $b) => [$a->difficulty, $a->priority] <=> [$b->difficulty, $b->priority]);
            foreach ($easiest[0]->requirements ?? [] as $group) {
                $suggest[] = $group[0];
            }
        }

        return new ShapeResult(false, 'insufficient_equipment', array_values(array_unique($suggest)), $empty);
    }
}

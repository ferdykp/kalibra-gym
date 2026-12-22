<?php

declare(strict_types=1);

namespace App\Domain\Program\Queries;

use App\Domain\Training\Data\CandidateView;
use App\Domain\Training\Data\MeasureType;
use App\Models\SlotCandidate;
use Illuminate\Support\Facades\DB;

/** Kandidat slot dalam bentuk DTO rule engine (dengan grup equipment). */
final class CandidateCatalog
{
    /** @return array<string, list<CandidateView>> kode slot → kandidat */
    public function bySlotCode(): array
    {
        $reqs = $this->requirements();
        $out = [];
        foreach (SlotCandidate::with('slot')->get() as $c) {
            $out[$c->slot->code][] = new CandidateView($c->exercise_id, $c->slot->code, $c->difficulty, $c->priority, $reqs[$c->exercise_id] ?? [], MeasureType::from($c->measure_type));
        }

        return $out;
    }

    /** @return list<CandidateView> */
    public function all(): array
    {
        return array_merge(...array_values($this->bySlotCode() ?: [[]]));
    }

    /**
     * Apakah alat untuk exercise ini dimiliki (semua grup terpenuhi, cukup salah satu di dalam grup).
     *
     * @param  list<string>  $owned
     */
    public function requirementsMet(int $exerciseId, array $owned): bool
    {
        foreach ($this->requirements()[$exerciseId] ?? [] as $group) {
            if (array_intersect($group, $owned) === []) {
                return false;
            }
        }

        return true;
    }

    /** @return array<int, list<list<string>>> */
    public function requirements(): array
    {
        $out = [];
        $rows = DB::table('exercise_equipment_requirements as r')->join('equipment as e', 'e.id', '=', 'r.equipment_id')
            ->orderBy('r.group_no')->get(['r.exercise_id', 'r.group_no', 'e.code']);
        foreach ($rows as $r) {
            $out[$r->exercise_id][$r->group_no][] = $r->code;
        }

        return array_map(fn (array $g) => array_values($g), $out);
    }
}

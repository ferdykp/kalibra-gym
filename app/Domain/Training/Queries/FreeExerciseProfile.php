<?php

declare(strict_types=1);

namespace App\Domain\Training\Queries;

use App\Models\Exercise;
use App\Models\SlotCandidate;

/**
 * CUS-02 (docs/02 §3.12): jenis ukuran dan tipe beban untuk exercise di sesi bebas.
 * Pakai data kandidat slot bila exercise itu ada di katalog program; selain itu tebak dari kategori/alat.
 */
final class FreeExerciseProfile
{
    private const LOAD_BY_EQUIPMENT = ['Barbell' => 'barbell', 'Dumbbell' => 'dumbbell', 'Cable' => 'cable', 'Machine' => 'machine_stack', 'Kettlebell' => 'dumbbell'];

    /** @return array{measure_type: string, load_type: ?string, step_kg: ?float, min_kg: ?float, start_kg: ?float} */
    public function for(Exercise $exercise): array
    {
        $cand = SlotCandidate::where('exercise_id', $exercise->id)->orderBy('priority')->first();
        $measure = $cand->measure_type ?? match (true) {
            $exercise->category === 'cardio' => 'cardio',
            $exercise->category === 'stretching' => 'time',
            $exercise->equipment_category === 'Bodyweight' => 'bodyweight_reps',
            default => 'weight_reps',
        };
        $load = $measure === 'weight_reps' ? ($cand->load_type ?? self::LOAD_BY_EQUIPMENT[$exercise->equipment_category] ?? null) : null;
        $cfg = $load !== null ? config("training.load_types.{$load}") : null;

        return [
            'measure_type' => $measure, 'load_type' => $load,
            'step_kg' => $cfg ? (float) $cfg['step'] : null, 'min_kg' => $cfg ? (float) $cfg['min'] : null,
            'start_kg' => $cand?->start_kg !== null ? (float) $cand->start_kg : ($cfg ? (float) $cfg['start'] : null),
        ];
    }
}

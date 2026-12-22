<?php

declare(strict_types=1);

namespace App\Domain\Program\Actions;

use App\Domain\Training\Rules\OneRepMax;
use App\Models\Adjustment;
use App\Models\Program;
use Illuminate\Support\Facades\DB;

/**
 * KNW-01..02 (docs/02 §3.15): pengguna mengisi set yang sudah ia kuasai (beban × repetisi) untuk exercise berbeban
 * yang belum punya beban kerja; beban kerja dihitung lewat Epley untuk rep_min, tanpa kalibrasi.
 */
final class ApplyKnownWeights
{
    public function __construct(private OneRepMax $orm) {}

    /**
     * @param  array<int|string, array{weight?: mixed, reps?: mixed}>  $entries  program_exercise_id → set yang diketahui
     * @return int jumlah exercise yang terisi
     */
    public function handle(Program $program, array $entries): int
    {
        return DB::transaction(function () use ($program, $entries) {
            $n = 0;
            $exercises = $program->exercises()->where('status', 'active')->where('measure_type', 'weight_reps')->whereNull('working_weight_kg')
                ->whereIn('id', array_keys($entries))->get();
            foreach ($exercises as $pe) {
                $e = $entries[$pe->id];
                if (! is_numeric($e['weight'] ?? null) || ! is_numeric($e['reps'] ?? null)) {
                    continue; // dikosongkan → tetap kalibrasi
                }
                $w = $this->orm->workingWeight((float) $e['weight'], (int) $e['reps'], (int) $pe->rep_min, (float) ($pe->step_kg ?? 1), (float) ($pe->min_kg ?? 0));
                $before = ['weight' => null, 'target_reps' => $pe->target_reps];
                $pe->update(['working_weight_kg' => $w, 'calibrated_at' => now(), 'target_reps' => array_fill(0, (int) $pe->sets, (int) $pe->rep_min)]);
                Adjustment::create([
                    'user_id' => $program->user_id, 'program_id' => $program->id, 'program_exercise_id' => $pe->id, 'rule_id' => 'KNW-01', 'reason_code' => 'known_weight',
                    'before' => $before, 'after' => ['weight' => $w, 'target_reps' => $pe->target_reps],
                    'message_params' => ['exercise_id' => $pe->exercise_id, 'weight' => $w, 'from' => ['weight' => (float) $e['weight'], 'reps' => (int) $e['reps']]], 'created_at' => now(),
                ]);
                $n++;
            }

            return $n;
        });
    }
}

<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\Exercise;
use App\Models\MovementSlot;
use App\Models\SlotCandidate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class SlotCandidateSeeder extends Seeder
{
    use SeedsFromJson;

    public function run(): void
    {
        $rows = $this->json('slot_candidates.json');
        $slots = MovementSlot::pluck('id', 'code');
        $equipment = Equipment::pluck('id', 'code');

        DB::transaction(function () use ($rows, $slots, $equipment) {
            foreach ($rows as $row) {
                $exerciseId = $this->exerciseIdByRef($row['source_id'], "slot {$row['slot']}");
                $slotId = $slots[$row['slot']] ?? throw new RuntimeException("Slot '{$row['slot']}' tidak ada. Jalankan MovementSlotSeeder.");

                Exercise::whereKey($exerciseId)->update(['name_id' => $row['name_id'], 'needs_supervision' => $row['needs_supervision']]);
                SlotCandidate::updateOrCreate(['movement_slot_id' => $slotId, 'exercise_id' => $exerciseId], [
                    'difficulty' => $row['difficulty'], 'priority' => $row['priority'], 'measure_type' => $row['measure_type'],
                    'load_type' => $row['load_type'], 'default_step_kg' => $row['step_kg'], 'start_kg' => $row['start_kg'], 'min_kg' => $row['min_kg'],
                ]);

                DB::table('exercise_equipment_requirements')->where('exercise_id', $exerciseId)->delete();
                foreach ($row['equipment_required'] as $g => $codes) {
                    foreach ($codes as $code) {
                        $id = $equipment[$code] ?? throw new RuntimeException("Equipment '{$code}' tidak ada (slot {$row['slot']}).");
                        DB::table('exercise_equipment_requirements')->insertOrIgnore(['exercise_id' => $exerciseId, 'group_no' => $g + 1, 'equipment_id' => $id]);
                    }
                }
            }
        });
    }
}

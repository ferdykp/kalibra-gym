<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Equipment;
use Illuminate\Database\Seeder;

final class EquipmentSeeder extends Seeder
{
    use SeedsFromJson;

    public function run(): void
    {
        foreach ($this->json('equipment.json') as $i => $row) {
            Equipment::updateOrCreate(['code' => $row['code']], [
                'name_id' => $row['name_id'], 'group' => $row['group'], 'load_type' => $row['load_type'],
                'default_common' => $row['default_common'], 'sort' => $i,
            ]);
        }
    }
}

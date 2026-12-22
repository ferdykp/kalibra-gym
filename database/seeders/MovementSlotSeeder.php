<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\MovementSlot;
use Illuminate\Database\Seeder;

final class MovementSlotSeeder extends Seeder
{
    use SeedsFromJson;

    public function run(): void
    {
        foreach ($this->json('slots.json') as $row) {
            MovementSlot::updateOrCreate(['code' => $row['code']], collect($row)->except('code')->all());
        }
    }
}

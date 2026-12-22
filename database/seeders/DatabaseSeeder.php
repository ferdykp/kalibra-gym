<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([EquipmentSeeder::class, MuscleSeeder::class]);
        Artisan::call('gym:import-exercises', ['--images' => app()->environment('testing') ? 'none' : 'active']);
        $this->call([MovementSlotSeeder::class, SlotCandidateSeeder::class, BeginnerGuideSeeder::class, GlossarySeeder::class]);
        $this->call(DemoUserSeeder::class);
    }
}

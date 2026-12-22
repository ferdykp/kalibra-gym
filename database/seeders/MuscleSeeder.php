<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Muscle;
use Illuminate\Database\Seeder;

final class MuscleSeeder extends Seeder
{
    private const MUSCLES = [
        'chest' => ['Chest', 'Chest'], 'shoulders' => ['Shoulders', 'Shoulders'],
        'triceps' => ['Triceps', 'Arms'], 'biceps' => ['Biceps', 'Arms'],
        'forearms' => ['Forearms', 'Arms'], 'lats' => ['Lats', 'Back'],
        'middle back' => ['Middle back', 'Back'], 'lower back' => ['Lower back', 'Back'],
        'traps' => ['Traps', 'Back'], 'neck' => ['Neck', 'Back'], 'abdominals' => ['Abs', 'Core'],
        'quadriceps' => ['Quads', 'Legs'], 'hamstrings' => ['Hamstrings', 'Legs'], 'glutes' => ['Glutes', 'Legs'],
        'calves' => ['Calves', 'Legs'], 'adductors' => ['Inner thighs', 'Legs'], 'abductors' => ['Outer thighs', 'Legs'],
    ];

    public function run(): void
    {
        foreach (self::MUSCLES as $code => [$name, $group]) {
            Muscle::updateOrCreate(['code' => $code], ['name_id' => $name, 'group' => $group]);
        }
    }
}

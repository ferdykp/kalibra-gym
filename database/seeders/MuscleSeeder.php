<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Muscle;
use Illuminate\Database\Seeder;

final class MuscleSeeder extends Seeder
{
    private const MUSCLES = [
        'chest' => ['Dada', 'Dada'], 'shoulders' => ['Bahu', 'Bahu'],
        'triceps' => ['Lengan belakang (trisep)', 'Lengan'], 'biceps' => ['Lengan depan (bisep)', 'Lengan'],
        'forearms' => ['Lengan bawah', 'Lengan'], 'lats' => ['Punggung samping (lats)', 'Punggung'],
        'middle back' => ['Punggung tengah', 'Punggung'], 'lower back' => ['Punggung bawah', 'Punggung'],
        'traps' => ['Trapezius', 'Punggung'], 'neck' => ['Leher', 'Punggung'], 'abdominals' => ['Perut', 'Core'],
        'quadriceps' => ['Paha depan', 'Kaki'], 'hamstrings' => ['Paha belakang', 'Kaki'], 'glutes' => ['Bokong', 'Kaki'],
        'calves' => ['Betis', 'Kaki'], 'adductors' => ['Paha dalam', 'Kaki'], 'abductors' => ['Paha luar', 'Kaki'],
    ];

    public function run(): void
    {
        foreach (self::MUSCLES as $code => [$name, $group]) {
            Muscle::updateOrCreate(['code' => $code], ['name_id' => $name, 'group' => $group]);
        }
    }
}

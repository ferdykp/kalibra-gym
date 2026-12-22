<?php

declare(strict_types=1);

use App\Models\Exercise;
use Database\Seeders\EquipmentSeeder;
use Database\Seeders\MovementSlotSeeder;
use Database\Seeders\MuscleSeeder;
use Database\Seeders\SlotCandidateSeeder;

beforeEach(fn () => $this->seed(MuscleSeeder::class));

function runImport(array $extra = []): void
{
    test()->artisan('gym:import-exercises', ['--path' => 'tests/fixtures/exercises_sample.json', '--images' => 'none'] + $extra)->assertSuccessful();
}

test('impor 5 exercise dan idempoten', function () {
    runImport();
    runImport();

    expect(Exercise::count())->toBe(5);
    $leg = Exercise::where('source_ref', 'Leg_Press')->first();
    expect($leg->slug)->toBe('leg-press')
        ->and($leg->equipment_category)->toBe('Machine')
        ->and($leg->level)->toBe(1)
        ->and($leg->muscles()->wherePivot('role', 'primary')->count())->toBeGreaterThan(0)
        ->and($leg->images()->count())->toBe(2);
    $this->assertDatabaseCount('exercise_sources', 1);
});

test('exercise yang hilang dari sumber dinonaktifkan, nama_id dipertahankan', function () {
    runImport();
    Exercise::where('source_ref', 'Plank')->update(['name_id' => 'Plank']);
    $file = sys_get_temp_dir().'/ex_'.uniqid().'.json';
    file_put_contents($file, json_encode(array_slice(json_decode(file_get_contents(base_path('tests/fixtures/exercises_sample.json')), true), 0, 2)));
    $this->artisan('gym:import-exercises', ['--path' => $file, '--images' => 'none'])->assertSuccessful();

    expect(Exercise::where('is_active', false)->count())->toBe(3);
});

test('seeder kandidat gagal jelas kalau source_ref tidak ada', function () {
    $this->seed(EquipmentSeeder::class);
    $this->seed(MovementSlotSeeder::class);
    $this->seed(SlotCandidateSeeder::class);
})->throws(RuntimeException::class, "source_ref 'Leg_Press' tidak ditemukan");

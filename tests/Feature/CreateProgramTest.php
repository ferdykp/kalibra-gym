<?php

declare(strict_types=1);

use App\Domain\Profile\Actions\CompleteOnboarding;
use App\Domain\Profile\Data\OnboardingData;
use App\Domain\Program\InsufficientEquipment;
use App\Models\Equipment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

function onboard(User $user, array $equipmentCodes, string $goal = 'muscle', int $days = 3, int $minutes = 60)
{
    return app(CompleteOnboarding::class)->handle($user, new OnboardingData($goal, $days, $minutes, Equipment::whereIn('code', $equipmentCodes)->pluck('id')->all()));
}

test('gym umum: 5 exercise per sesi di fase 1, perlu kalibrasi', function () {
    $user = User::factory()->create();
    $program = onboard($user, Equipment::where('default_common', true)->pluck('code')->all());

    $byType = $program->exercises()->with('slot', 'exercise')->get()->groupBy(fn ($e) => $e->slot->session_type);
    expect($byType['A']->pluck('exercise.source_ref')->all())->toBe(['Leg_Press', 'Leverage_Chest_Press', 'Wide-Grip_Lat_Pulldown', 'Butt_Lift_Bridge', 'Plank'])
        ->and($byType['B']->pluck('exercise.source_ref')->sort()->values()->all())->toBe(collect(['Hyperextensions_Back_Extensions', 'Machine_Shoulder_Military_Press', 'Seated_Cable_Cable_Rows', 'Seated_Leg_Curl', 'Side_Bridge'])->map(fn ($r) => $r === 'Seated_Cable_Cable_Rows' ? 'Seated_Cable_Rows' : $r)->sort()->values()->all())
        ->and($program->phase_boundaries)->toBe([6, 24, 36])
        ->and($program->exercises()->where('measure_type', 'weight_reps')->whereNotNull('working_weight_kg')->count())->toBe(0)
        ->and($user->profile->onboarded_at)->not->toBeNull();
});

test('frekuensi 4+ dibatasi 3 dan permintaan asli disimpan (STR-01)', function () {
    $user = User::factory()->create();
    onboard($user, Equipment::where('default_common', true)->pluck('code')->all(), days: 5);
    expect($user->profile->days_per_week)->toBe(3)->and($user->profile->requested_days_per_week)->toBe(5);
});

test('hanya treadmill: insufficient_equipment dan tidak ada yang tersimpan', function () {
    $user = User::factory()->create();
    expect(fn () => onboard($user, ['treadmill']))->toThrow(InsufficientEquipment::class);
    expect($user->programs()->count())->toBe(0)->and($user->profile()->count())->toBe(0);
});

test('durasi pendek memangkas exercise (DUR-02)', function () {
    $user = User::factory()->create();
    $program = onboard($user, Equipment::where('default_common', true)->pluck('code')->all(), goal: 'general', minutes: 30);
    $a = $program->exercises()->whereHas('slot', fn ($q) => $q->where('session_type', 'A'))->count();
    expect($a)->toBeLessThan(5);
});

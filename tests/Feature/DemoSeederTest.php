<?php

declare(strict_types=1);

use App\Models\Adjustment;
use App\Models\Offer;
use App\Models\SessionExercise;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;

test('seeder demo membuat akun dan riwayat yang konsisten, idempoten', function () {
    $this->seed(DatabaseSeeder::class); // di environment testing, demo dilewati
    expect(User::count())->toBe(0);

    (new DemoUserSeeder)->seed();
    (new DemoUserSeeder)->seed(); // aman diulang

    expect(User::pluck('email')->all())->toContain(...array_keys(DemoUserSeeder::ACCOUNTS))->and(User::where('email', 'like', '%@kalibra.test')->count())->toBeGreaterThanOrEqual(6);

    $demo = User::where('email', 'demo@kalibra.test')->first();
    $p = $demo->activeProgram;
    expect($demo->workoutSessions()->where('status', 'finished')->count())->toBe(14)
        ->and($p->counted_sessions)->toBe(14)->and($p->current_phase)->toBe(2)
        ->and(SessionExercise::where('user_id', $demo->id)->where('is_pr', true)->exists())->toBeTrue()
        ->and(Adjustment::where('user_id', $demo->id)->exists())->toBeTrue()
        ->and(Offer::where('user_id', $demo->id)->where('type', 'phase_upgrade')->count())->toBe(2);

    // kondisi onboarding tiap akun
    expect(User::where('email', 'new@kalibra.test')->first()->profile)->toBeNull()
        ->and(User::where('email', 'onboarding@kalibra.test')->first()->profile->onboarded_at)->toBeNull()
        ->and(User::where('email', 'beginner@kalibra.test')->first()->workoutSessions()->count())->toBe(0);

    // login demo bekerja dan halaman utama terbuka
    $this->actingAs($demo)->get('/home')->assertOk()->assertSee('You are ready to try');
    $this->get('/progress')->assertOk()->assertSee('Leg press');
});

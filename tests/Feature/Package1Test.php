<?php

declare(strict_types=1);

use App\Domain\Profile\Actions\CompleteOnboarding;
use App\Domain\Profile\Data\OnboardingData;
use App\Domain\Training\Actions\AdvancePhase;
use App\Models\Adjustment;
use App\Models\Equipment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $u = User::factory()->create();
    $u->profile()->create(['disclaimer_accepted_at' => now()]);
    app(CompleteOnboarding::class)->handle($u, new OnboardingData('muscle', 3, 60, Equipment::where('default_common', true)->pluck('id')->all()));
    $this->user = $u->fresh();
    $this->program = $this->user->activeProgram;
});

test('hapus alat di profil: exercise terdampak ditawarkan, lalu diganti saat disetujui', function () {
    $without = Equipment::where('default_common', true)->where('code', '!=', 'leg_press_machine')->pluck('id')->all();
    $this->actingAs($this->user)->patch('/profile/equipment', ['equipment' => $without])->assertRedirect('/profile')
        ->assertSessionHas('equipment_affected', fn ($list) => collect($list)->pluck('name')->contains('Leg press'));

    // belum diganti diam-diam (P-06)
    expect($this->program->exercises()->where('status', 'active')->whereHas('exercise', fn ($q) => $q->where('source_ref', 'Leg_Press'))->exists())->toBeTrue();

    $this->post('/profile/equipment/apply')->assertRedirect('/profile');
    $a1 = $this->program->exercises()->where('status', 'active')->whereHas('slot', fn ($q) => $q->where('code', 'A1'))->first();
    expect($a1->exercise->source_ref)->toBe('Bodyweight_Squat');
});

test('ganti tujuan menyelaraskan cardio dan mencatat riwayat', function () {
    $this->actingAs($this->user)->patch('/profile/goal', ['goal' => 'fat_loss'])->assertRedirect('/profile');
    expect($this->program->fresh()->goal)->toBe('fat_loss')
        ->and($this->program->exercises()->where('status', 'active')->whereHas('slot', fn ($q) => $q->where('code', 'CARDIO'))->exists())->toBeTrue()
        ->and(Adjustment::where('reason_code', 'goal_changed')->exists())->toBeTrue();
});

test('naik fase: kartu pengumuman tampil sekali', function () {
    $this->program->update(['counted_sessions' => 6]);
    app(AdvancePhase::class)->handle($this->program->fresh());
    $this->actingAs($this->user->fresh())->get('/home')->assertSee('Congrats, you reached Phase 2');
    $this->post('/program/phase-seen')->assertRedirect('/home');
    $this->actingAs($this->user->fresh())->get('/home')->assertDontSee('Congrats, you reached Phase 2');
});

test('lulus: Beranda mengarah ke layar kelulusan sekali', function () {
    $this->program->update(['graduated_at' => now(), 'counted_sessions' => 36, 'current_phase' => 4, 'phase_announced' => 4]);
    $this->actingAs($this->user)->get('/home')->assertRedirect('/graduate');
    $this->get('/graduate')->assertOk()->assertSee('You finished your first 12 weeks');
    $this->post('/graduate')->assertRedirect('/home');
    $this->get('/home')->assertOk();
});

test('halaman error berbahasa Inggris', function () {
    $this->actingAs($this->user)->get('/library/tidak-ada-exercise-ini')->assertNotFound()->assertSee('Page not found');
});

test('Beranda: pratinjau isi sesi dan pesan saat offline tersedia', function () {
    $this->actingAs($this->user)->get('/home')->assertSee('Leg press')->assertSee('Connect to the internet to start');
});

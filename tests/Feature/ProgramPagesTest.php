<?php

declare(strict_types=1);

use App\Domain\Profile\Actions\CompleteOnboarding;
use App\Domain\Profile\Data\OnboardingData;
use App\Domain\Program\Actions\SwapExercise;
use App\Models\Equipment;
use App\Models\ProgramExercise;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->user = User::factory()->create();
    $this->user->profile()->create(['disclaimer_accepted_at' => now()]);
    $this->program = app(CompleteOnboarding::class)->handle($this->user, new OnboardingData('muscle', 3, 60, Equipment::where('default_common', true)->pluck('id')->all()));
});

test('pengguna baru diarahkan ke disclaimer lalu onboarding', function () {
    $fresh = User::factory()->create();
    $this->actingAs($fresh)->get('/beranda')->assertRedirect('/disclaimer');
    $this->actingAs($fresh)->post('/disclaimer')->assertRedirect('/onboarding');
    $this->actingAs($fresh->fresh())->get('/beranda')->assertRedirect('/onboarding');
    expect($fresh->fresh()->profile->disclaimer_accepted_at)->not->toBeNull();
});

test('onboarding lewat HTTP membuat program dan mengarah ke ringkasan', function () {
    $fresh = User::factory()->create();
    $this->actingAs($fresh)->post('/disclaimer');
    $this->post('/onboarding', [
        'goal' => 'general', 'days' => 5, 'minutes' => 60,
        'equipment' => Equipment::where('default_common', true)->pluck('id')->all(),
    ])->assertRedirect('/program/ringkasan');
    $this->get('/program/ringkasan')->assertOk()->assertSee('Program 12 minggu kamu siap')->assertSee('Leg press');
});

test('equipment kurang menampilkan pesan dan kembali', function () {
    $fresh = User::factory()->create();
    $this->actingAs($fresh)->post('/disclaimer');
    $this->post('/onboarding', ['goal' => 'muscle', 'days' => 3, 'minutes' => 60, 'equipment' => [Equipment::where('code', 'treadmill')->value('id')]])
        ->assertSessionHas('equipment_error');
});

test('beranda dan program tampil', function () {
    $this->actingAs($this->user)->get('/beranda')->assertOk()->assertSee('Sesi A')->assertSee('Mulai latihan');
    $this->get('/program')->assertOk()->assertSee('Leg press')->assertSee('Dikalibrasi di sesi pertama')->assertSee('Peta fase');
});

test('tukar exercise: lama replaced, baru perlu kalibrasi', function () {
    $pe = $this->program->exercises()->whereHas('exercise', fn ($q) => $q->where('source_ref', 'Leg_Press'))->first();
    $pe->update(['working_weight_kg' => 40]);
    $alts = app(SwapExercise::class)->alternatives($pe->setRelation('program', $this->program));
    expect($alts->pluck('exercise.source_ref')->all())->toContain('Bodyweight_Squat')->not->toContain('Goblet_Squat'); // fase 1: difficulty ≤ 1

    $this->actingAs($this->user)->post("/program/exercises/{$pe->id}/swap", ['exercise_id' => $alts->first()->exercise_id])->assertRedirect('/program');
    $pe->refresh();
    expect($pe->status)->toBe('replaced');
    $new = ProgramExercise::find($pe->replaced_by_id);
    expect($new->working_weight_kg)->toBeNull()->and($new->status)->toBe('active');
});

test('pengguna lain tidak bisa mengubah program exercise orang lain', function () {
    $pe = $this->program->exercises()->first();
    $other = User::factory()->create();
    $other->profile()->create(['disclaimer_accepted_at' => now(), 'onboarded_at' => now()]);
    $this->actingAs($other)->post("/program/exercises/{$pe->id}/step", ['step_kg' => 2])->assertForbidden();
    $this->post("/program/exercises/{$pe->id}/swap", ['exercise_id' => 1])->assertForbidden();
});

test('atur step', function () {
    $pe = $this->program->exercises()->where('measure_type', 'weight_reps')->first();
    $this->actingAs($this->user)->post("/program/exercises/{$pe->id}/step", ['step_kg' => 2.5])->assertRedirect('/program');
    expect($pe->fresh()->step_kg)->toBe(2.5);
});

test('onboarding menampilkan data diri dulu, lalu tujuan, dan opsi "Tidak ada yang dihindari"', function () {
    $fresh = User::factory()->create();
    $this->actingAs($fresh)->post('/disclaimer');
    $this->actingAs($fresh->fresh())->get('/onboarding')->assertOk()
        ->assertSeeInOrder(['Data diri', 'Tujuan', 'Hari latihan', 'Durasi', 'Equipment', 'Gerakan dihindari'])
        ->assertSee('Tidak ada yang dihindari')->assertSee('BMI hanya perkiraan kasar');
});

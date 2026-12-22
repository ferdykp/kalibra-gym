<?php

declare(strict_types=1);

use App\Domain\Profile\Actions\CompleteOnboarding;
use App\Domain\Profile\Data\OnboardingData;
use App\Domain\Program\Actions\SwapExercise;
use App\Domain\Program\Queries\WarmupPlan;
use App\Domain\Program\Queries\WeekSchedule;
use App\Domain\Training\Actions\AdvancePhase;
use App\Models\Equipment;
use App\Models\ProgramExercise;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->user = User::factory()->create();
    $this->user->profile()->create(['disclaimer_accepted_at' => now()]);
    $this->program = app(CompleteOnboarding::class)->handle($this->user, new OnboardingData('muscle', 3, 60, Equipment::where('default_common', true)->pluck('id')->all()));
});

test('pengguna baru diarahkan ke disclaimer lalu onboarding', function () {
    $fresh = User::factory()->create();
    $this->actingAs($fresh)->get('/home')->assertRedirect('/disclaimer');
    $this->actingAs($fresh)->post('/disclaimer')->assertRedirect('/onboarding');
    $this->actingAs($fresh->fresh())->get('/home')->assertRedirect('/onboarding');
    expect($fresh->fresh()->profile->disclaimer_accepted_at)->not->toBeNull();
});

test('onboarding lewat HTTP membuat program dan mengarah ke ringkasan', function () {
    $fresh = User::factory()->create();
    $this->actingAs($fresh)->post('/disclaimer');
    $this->post('/onboarding', ['experience' => 'none',
        'goal' => 'general', 'days' => 5, 'minutes' => 60,
        'equipment' => Equipment::where('default_common', true)->pluck('id')->all(),
    ])->assertRedirect('/program/summary');
    $this->get('/program/summary')->assertOk()->assertSee('your program is ready')->assertSee('Leg press');
});

test('equipment kurang menampilkan pesan dan kembali', function () {
    $fresh = User::factory()->create();
    $this->actingAs($fresh)->post('/disclaimer');
    $this->post('/onboarding', ['experience' => 'none', 'goal' => 'muscle', 'days' => 3, 'minutes' => 60, 'equipment' => [Equipment::where('code', 'treadmill')->value('id')]])
        ->assertSessionHas('equipment_error');
});

test('beranda dan program tampil', function () {
    $this->actingAs($this->user)->get('/home')->assertOk()->assertSee('Full Body 1')->assertSee('Start workout');
    $this->get('/program')->assertOk()->assertSee('Leg press')->assertSee('Starting weight found in your first session')->assertSee('Phase map');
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

test('onboarding satu pertanyaan per layar: urutan langkah, tanpa langkah gerakan dihindari', function () {
    $fresh = User::factory()->create();
    $this->actingAs($fresh)->post('/disclaimer');
    $this->actingAs($fresh->fresh())->get('/onboarding')->assertOk()
        ->assertSeeInOrder(['How much training experience', 'What should we call you?', 'How old are you', 'How tall are you?', 'What is your current weight?', 'What is your main goal?', 'Any areas you want to focus on?', 'When can you train?', 'How long is each session?', 'Where do you train?'])
        ->assertSee('Regular gym')->assertSee('BMI is only a rough estimate')->assertDontSee('want to avoid');
    $this->get('/profile')->assertSee('Nothing to avoid');
});

test('onboarding menyimpan hari latihan dan Beranda menampilkan jadwal minggu ini', function () {
    $fresh = User::factory()->create();
    $this->actingAs($fresh)->post('/disclaimer');
    $this->actingAs($fresh->fresh())->post('/onboarding', ['experience' => 'none',
        'goal' => 'muscle', 'days' => 3, 'training_days' => [1, 3, 5], 'minutes' => 60,
        'equipment' => Equipment::where('default_common', true)->pluck('id')->all(),
    ])->assertRedirect('/program/summary');
    expect($fresh->fresh()->profile->training_days)->toBe([1, 3, 5]);
    $this->get('/program/summary')->assertSee('Your first session');
    $this->actingAs($fresh->fresh())->get('/home')->assertOk()->assertSee('Full Body 1')->assertSee('Legs · Chest · Back')->assertSee('Week 1')->assertSee('Mon')->assertSee('Fri');
});

test('pilih 4 hari dibatasi 3 (STR-01)', function () {
    $fresh = User::factory()->create();
    $this->actingAs($fresh)->post('/disclaimer');
    $this->actingAs($fresh->fresh())->post('/onboarding', ['experience' => 'none',
        'goal' => 'muscle', 'days' => 4, 'training_days' => [1, 3, 5], 'minutes' => 60,
        'equipment' => Equipment::where('default_common', true)->pluck('id')->all(),
    ]);
    $p = $fresh->fresh()->profile;
    expect($p->days_per_week)->toBe(3)->and($p->requested_days_per_week)->toBe(4);
    $this->actingAs($fresh)->post('/onboarding', ['experience' => 'none', 'goal' => 'muscle', 'days' => 3, 'training_days' => [1, 2, 3, 4], 'minutes' => 60, 'equipment' => [1]])->assertSessionHasErrors('training_days');
});

test('Beranda hanya menampilkan satu tawaran dengan penjelasan', function () {
    $this->program->update(['counted_sessions' => 6]);
    app(AdvancePhase::class)->handle($this->program->fresh());
    $html = $this->actingAs($this->user->fresh())->get('/home')->assertOk()->assertSee('Why?')->assertSee('+1 more offers')->getContent();
    expect(substr_count($html, 'name="accept" value="1"'))->toBe(1);
});

test('jadwal ke depan bergantian 1-2 di hari latihan dan bergeser sesuai urutan', function () {
    $this->user->profile->update(['training_days' => [1, 3, 5], 'timezone' => 'Asia/Jakarta']);
    $program = $this->user->fresh()->activeProgram;
    $schedule = app(WeekSchedule::class);
    $tuesday = CarbonImmutable::parse('2026-12-22 08:00', 'Asia/Jakarta'); // Selasa

    $u = $schedule->upcoming($this->user->fresh(), $program, 4, $tuesday);
    expect(array_map(fn ($x) => [$x['date']->toDateString(), $x['type']], $u))->toBe([
        ['2026-12-23', 'A'], ['2026-12-25', 'B'], ['2026-12-28', 'A'], ['2026-12-30', 'B'],
    ]);

    $program->update(['next_sequence_no' => 2]);
    expect($schedule->upcoming($this->user->fresh(), $program->fresh(), 1, $tuesday)[0]['type'])->toBe('B');

    $this->actingAs($this->user)->get('/program')->assertOk()->assertSee('Coming up')->assertSee('Why only 2 workouts?');
});

test('pemanasan (STR-08) memakai alat cardio yang dimiliki, atau tanpa alat', function () {
    $plan = app(WarmupPlan::class);
    $user = $this->user->fresh();
    $w = $plan->for($user);
    expect($w['minutes'])->toBe(5)->and($w['name'])->toBe('Treadmill walk');

    $user->equipment()->sync(Equipment::where('code', 'stationary_bike')->pluck('id'));
    expect($plan->for($user->fresh())['name'])->toBe('Stationary bike');

    $user->equipment()->sync(Equipment::where('code', 'dumbbells')->pluck('id'));
    expect($plan->for($user->fresh()))->toMatchArray(['name' => 'Bodyweight warm-up', 'images' => [], 'slug' => null]);
});

test('program dan detail exercise menampilkan pemanasan dan peta otot', function () {
    $this->actingAs($this->user)->get('/program')->assertOk()->assertSee('Warm-up')->assertSee('Treadmill walk');
    $this->get('/library/leg-press')->assertOk()->assertSee('muscle-map', false)->assertSee('class="mm mp"', false);
});

<?php

declare(strict_types=1);

use App\Domain\Profile\Actions\CompleteOnboarding;
use App\Domain\Profile\Data\OnboardingData;
use App\Domain\Program\Queries\ProgramOverview;
use App\Domain\Training\Actions\StartSession;
use App\Models\Equipment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->common = Equipment::where('default_common', true)->pluck('id')->all();
    $this->onboard = function (string $level, int $days) {
        $u = User::factory()->create();
        $u->profile()->create(['disclaimer_accepted_at' => now()]);
        $p = app(CompleteOnboarding::class)->handle($u, new OnboardingData('muscle', $days, 60, $this->common, experience: $level));

        return [$u, $p];
    };
});

test('pemula baru: full body mulai fase 1', function () {
    [, $p] = ($this->onboard)('none', 3);
    expect($p->split)->toBe('full_body')->and($p->current_phase)->toBe(1)->and($p->phase_boundaries)->toBe([6, 24, 36]);
});

test('sedikit pengalaman: full body mulai fase 2 tanpa pengumuman naik fase, 3 set gerakan utama', function () {
    [$u, $p] = ($this->onboard)('novice', 3);
    expect($p->split)->toBe('full_body')->and($p->current_phase)->toBe(2)->and($p->phase_announced)->toBe(2)
        ->and($p->phase_boundaries[0])->toBe(0)
        ->and(app(ProgramOverview::class)->exercises($p, 'A')->first()->sets)->toBe(3);
    $this->actingAs($u)->get('/home')->assertOk()->assertDontSee('Congrats, you reached');
});

test('rutin 4 hari: Upper/Lower mulai fase 3 dengan nama sesi Upper Body / Lower Body', function () {
    [$u, $p] = ($this->onboard)('intermediate', 4);
    expect($p->split)->toBe('upper_lower')->and($p->current_phase)->toBe(3)->and($p->days_per_week)->toBe(4);

    $overview = app(ProgramOverview::class);
    $upper = $overview->exercises($p, 'A')->map(fn ($e) => $e->slot->code)->all();
    $lower = $overview->exercises($p, 'B')->map(fn ($e) => $e->slot->code)->all();
    expect($upper)->each->toStartWith('U')->and($lower)->each->toStartWith('L')->and(count($upper))->toBeGreaterThanOrEqual(5);

    $this->actingAs($u)->get('/program')->assertOk()->assertSee('Upper Body')->assertSee('Lower Body')->assertSee('Skipped (your experience)');
    $this->get('/home')->assertOk()->assertSee('Upper Body');
});

test('rutin tapi 3 hari: tetap full body, mulai fase 3', function () {
    [, $p] = ($this->onboard)('intermediate', 3);
    expect($p->split)->toBe('full_body')->and($p->current_phase)->toBe(3);
});

test('onboarding lewat HTTP menyimpan pengalaman; ganti 4→3 hari pada Upper/Lower diminta ulang program', function () {
    $u = User::factory()->create();
    $this->actingAs($u)->post('/disclaimer');
    $this->post('/onboarding', ['experience' => 'intermediate', 'goal' => 'strength', 'days' => 4, 'training_days' => [1, 2, 4, 5], 'minutes' => 75, 'equipment' => $this->common])
        ->assertRedirect('/program/summary');
    $u = $u->fresh();
    expect($u->profile->experience)->toBe('intermediate')->and($u->activeProgram->split)->toBe('upper_lower');

    $this->patch('/profile/schedule', ['training_days' => [1, 3, 5], 'minutes' => 75])->assertSessionHas('status', __('profile.split_change'));
    expect($u->fresh()->activeProgram->days_per_week)->toBe(4);

    $this->post('/profile/restart', ['password' => 'password', 'experience' => 'none'])->assertRedirect('/program/summary');
    $u = $u->fresh();
    expect($u->profile->experience)->toBe('none')->and($u->profile->days_per_week)->toBe(3)
        ->and($u->activeProgram->split)->toBe('full_body')->and($u->activeProgram->current_phase)->toBe(1);
});

test('mahir 5 hari: Push/Pull/Legs mulai fase 3, sesi berputar Push → Pull → Legs', function () {
    [$u, $p] = ($this->onboard)('advanced', 5);
    expect($p->split)->toBe('ppl')->and($p->current_phase)->toBe(3)->and($p->days_per_week)->toBe(5)
        ->and(array_map(fn ($n) => $p->typeFor($n), [1, 2, 3, 4]))->toBe(['A', 'B', 'C', 'A']);

    $overview = app(ProgramOverview::class);
    foreach (['A' => 'P', 'B' => 'Q', 'C' => 'G'] as $type => $prefix) {
        $codes = $overview->exercises($p, $type)->map(fn ($e) => $e->slot->code)->all();
        expect(count($codes))->toBeGreaterThanOrEqual(5)->and($codes)->each->toStartWith($prefix);
    }

    $session = app(StartSession::class)->handle($u, (string) Str::uuid(), CarbonImmutable::now());
    expect($session->session_type)->toBe('A');

    $this->actingAs($u)->get('/program')->assertOk()->assertSee('Push')->assertSee('Pull')->assertSee('Legs')->assertSee('How does Push/Pull/Legs work?');
    $this->get('/program/summary')->assertOk()->assertSee('Push/Pull/Legs');
});

test('SPL-01: split dipilih di onboarding dan saat ulang program; pilihan tidak sah jatuh ke default', function () {
    $u = User::factory()->create();
    $this->actingAs($u)->post('/disclaimer');
    $this->post('/onboarding', ['experience' => 'intermediate', 'split' => 'ppl', 'goal' => 'muscle', 'days' => 3, 'training_days' => [1, 3, 5], 'minutes' => 75, 'equipment' => $this->common])
        ->assertRedirect('/program/summary');
    $u = $u->fresh();
    expect($u->profile->split_preference)->toBe('ppl')->and($u->activeProgram->split)->toBe('ppl')
        ->and($u->activeProgram->sessionTypes())->toBe(['A', 'B', 'C']);

    $this->post('/profile/restart', ['password' => 'password', 'split' => 'upper_lower'])->assertRedirect('/program/summary');
    expect($u->fresh()->activeProgram->split)->toBe('full_body'); // UL butuh ≥ 4 hari → default menengah 3 hari

    $this->post('/onboarding', ['split' => 'bro_split'])->assertRedirect(); // sudah onboarding; nilai aneh tidak diproses
    $this->post('/profile/restart', ['password' => 'password', 'split' => 'bro_split'])->assertSessionHasErrors('split', null, 'restart');
});

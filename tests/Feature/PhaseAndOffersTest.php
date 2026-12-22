<?php

declare(strict_types=1);

use App\Domain\Profile\Actions\CompleteOnboarding;
use App\Domain\Profile\Data\OnboardingData;
use App\Domain\Program\Actions\UpdateSchedule;
use App\Domain\Training\Actions\AdvancePhase;
use App\Domain\Training\Actions\RespondToOffer;
use App\Models\Adjustment;
use App\Models\Equipment;
use App\Models\Offer;
use App\Models\User;
use App\Models\WorkoutSession;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->user = User::factory()->create();
    $this->user->profile()->create(['disclaimer_accepted_at' => now()]);
    app(CompleteOnboarding::class)->handle($this->user, new OnboardingData('muscle', 3, 60, Equipment::where('default_common', true)->pluck('id')->all()));
    $this->program = $this->user->fresh()->activeProgram;
});

function sess($test): array
{
    return $test->actingAs($test->user)->postJson('/api/sessions', ['client_uuid' => (string) Str::uuid()])->json();
}

function sync($test, string $uuid, array $ops)
{
    return $test->postJson("/api/sessions/{$uuid}/sync", ['ops' => $ops])->assertOk();
}

function o(string $type, array $payload = []): array
{
    return ['op_id' => (string) Str::uuid(), 'type' => $type, 'at' => now()->toIso8601String(), 'payload' => $payload];
}

function ws(int $se, int $no, float $kg, int $reps, string $reserve = '2_3'): array
{
    return o('set_upserted', ['set_uuid' => (string) Str::uuid(), 'session_exercise_id' => $se, 'set_no' => $no, 'kind' => 'working', 'weight_kg' => $kg, 'reps' => $reps, 'reserve' => $reserve]);
}

test('PhaseAdvance: sesi ke-6 → fase 2: parameter baru, slot 6 aktif, maks 2 penawaran upgrade', function () {
    $this->program->update(['counted_sessions' => 6]);
    app(AdvancePhase::class)->handle($this->program);
    $p = $this->program->fresh();

    expect($p->current_phase)->toBe(2);
    $active = $p->exercises()->where('status', 'active')->with('slot')->get();
    expect($active->pluck('slot.code')->all())->toContain('A6', 'B6')
        ->and($active->firstWhere('slot.code', 'A1')->sets)->toBe(3)
        ->and($active->firstWhere('slot.code', 'A1')->rep_min)->toBe(8)
        ->and($active->firstWhere('slot.code', 'A1')->target_reps)->toBe([8, 8, 8])
        ->and($active->firstWhere('slot.code', 'A6')->needsCalibration())->toBeTrue();

    $offers = Offer::where('program_id', $p->id)->where('type', 'phase_upgrade')->get();
    expect($offers)->toHaveCount(2)->and($offers->pluck('payload.slot')->all())->toBe(['A1', 'B1']);
});

test('PhaseAdvance: terima upgrade → exercise baru butuh kalibrasi; fase 4 → lulus tanpa penawaran', function () {
    $this->program->update(['counted_sessions' => 6]);
    app(AdvancePhase::class)->handle($this->program);
    $offer = Offer::where('type', 'phase_upgrade')->first();
    app(RespondToOffer::class)->handle($offer, true);
    $a1 = $this->program->fresh()->exercises()->where('status', 'active')->whereHas('slot', fn ($q) => $q->where('code', 'A1'))->first();
    expect($a1->exercise->source_ref)->toBe('Goblet_Squat')->and($a1->needsCalibration())->toBeTrue()->and($offer->fresh()->status)->toBe('accepted');

    $this->program->refresh()->update(['counted_sessions' => 36, 'current_phase' => 3]);
    Offer::query()->delete();
    app(AdvancePhase::class)->handle($this->program->fresh());
    expect($this->program->fresh()->graduated_at)->not->toBeNull()->and(Offer::count())->toBe(0);
});

test('menolak penawaran tidak mengubah program', function () {
    $this->program->update(['counted_sessions' => 6]);
    app(AdvancePhase::class)->handle($this->program);
    $offer = Offer::where('type', 'phase_upgrade')->first();
    app(RespondToOffer::class)->handle($offer, false);
    expect($offer->fresh()->status)->toBe('declined')
        ->and($this->program->fresh()->exercises()->where('status', 'active')->whereHas('slot', fn ($q) => $q->where('code', 'A1'))->first()->exercise->source_ref)->toBe('Leg_Press');
});

test('EvaluateSession: gagal kedua → reset ADJ-01 dan jendela pasca-reset', function () {
    $pe = $this->program->exercises()->whereHas('exercise', fn ($q) => $q->where('source_ref', 'Leg_Press'))->first();
    $pe->update(['working_weight_kg' => 40, 'fail_streak' => 1, 'rep_min' => 10, 'rep_max' => 12, 'target_reps' => [10, 10]]);
    $snap = sess($this);
    $se = collect($snap['exercises'])->first(fn ($e) => $e['exercise']['name'] === 'Leg press');
    sync($this, $snap['session']['uuid'], [ws($se['id'], 1, 40, 8, '0_1'), ws($se['id'], 2, 40, 7, '0_1'), o('session_finished')]);

    $pe->refresh();
    expect($pe->working_weight_kg)->toBe(30.0)->and($pe->fail_streak)->toBe(0)->and($pe->reset_count)->toBe(1)->and($pe->post_reset_sessions_left)->toBe(4)->and($pe->target_reps)->toBe([10, 10]);
    $adj = Adjustment::where('program_exercise_id', $pe->id)->first();
    expect($adj->rule_id)->toBe('ADJ-01')->and($adj->reason_code)->toBe('reset')->and($adj->before['weight'])->toBe(40)->and($adj->after['weight'])->toBe(30);
});

test('EvaluateSession: dua kegagalan di jendela pasca-reset → penawaran tukar', function () {
    $pe = $this->program->exercises()->whereHas('exercise', fn ($q) => $q->where('source_ref', 'Leg_Press'))->first();
    $pe->update(['working_weight_kg' => 30, 'post_reset_sessions_left' => 3, 'post_reset_fails' => 1, 'rep_min' => 10, 'rep_max' => 12, 'target_reps' => [10, 10]]);
    $snap = sess($this);
    $se = collect($snap['exercises'])->first(fn ($e) => $e['exercise']['name'] === 'Leg press');
    sync($this, $snap['session']['uuid'], [ws($se['id'], 1, 30, 8, '2_3'), ws($se['id'], 2, 30, 8, '2_3'), o('session_finished')]);

    $offer = Offer::where('type', 'swap_after_reset')->first();
    expect($offer)->not->toBeNull()->and($offer->program_exercise_id)->toBe($pe->id)->and($offer->payload['alternatives'])->not->toBeEmpty();
});

test('PR dan best_weight: naik beban menandai PR', function () {
    $pe = $this->program->exercises()->whereHas('exercise', fn ($q) => $q->where('source_ref', 'Leg_Press'))->first();
    $pe->update(['working_weight_kg' => 50, 'best_weight_kg' => 40, 'rep_min' => 10, 'rep_max' => 12, 'target_reps' => [10, 10]]);
    $snap = sess($this);
    $se = collect($snap['exercises'])->first(fn ($e) => $e['exercise']['name'] === 'Leg press');
    $res = sync($this, $snap['session']['uuid'], [ws($se['id'], 1, 50, 10), ws($se['id'], 2, 50, 10), o('session_finished')])->json();
    expect($res['summary']['prs'][0]['name'])->toBe('Leg press')->and($pe->fresh()->best_weight_kg)->toBe(50.0);
});

test('UpdateSchedule: turun ke 2x/minggu menghitung ulang batas fase dan mencatat riwayat', function () {
    $this->program->update(['counted_sessions' => 10, 'current_phase' => 2]);
    app(UpdateSchedule::class)->handle($this->program->fresh(), 2);
    $p = $this->program->fresh();
    expect($p->days_per_week)->toBe(2)->and($p->phase_boundaries)->toBe([4, 16, 24])->and($this->user->profile->fresh()->days_per_week)->toBe(2);
    expect(Adjustment::where('rule_id', 'STR-06')->exists())->toBeTrue();
});

test('UpdateSchedule: durasi lebih singkat memangkas exercise', function () {
    $before = $this->program->exercises()->where('status', 'active')->count();
    app(UpdateSchedule::class)->handle($this->program->fresh(), null, 30);
    expect($this->program->fresh()->exercises()->where('status', 'active')->count())->toBeLessThan($before);
});

test('EvaluateConsistency: dua minggu rendah → penawaran; cooldown 14 hari', function () {
    $this->program->update(['started_at' => now()->subWeeks(5)]);
    $mk = fn (int $weeksAgo, int $n) => collect(range(1, $n))->each(fn () => WorkoutSession::create([
        'uuid' => (string) Str::uuid(), 'user_id' => $this->user->id, 'program_id' => $this->program->id, 'sequence_no' => random_int(100, 99999),
        'session_type' => 'A', 'phase' => 1, 'status' => 'finished', 'started_at' => now()->subWeeks($weeksAgo)->startOfWeek()->addDay(), 'counted' => true,
    ]));
    $mk(1, 1);
    $mk(2, 1);
    $this->artisan('gym:evaluate-consistency')->assertSuccessful();
    $offer = Offer::where('type', 'frequency_down')->first();
    expect($offer)->not->toBeNull()->and($offer->payload)->toBe(['from' => 3, 'to' => 2]);

    $offer->update(['status' => 'declined']);
    $this->artisan('gym:evaluate-consistency')->assertSuccessful();
    expect(Offer::where('type', 'frequency_down')->count())->toBe(1); // cooldown
});

test('beranda menampilkan kartu penawaran dan menerima jawaban', function () {
    $this->program->update(['counted_sessions' => 6]);
    app(AdvancePhase::class)->handle($this->program);
    $offer = Offer::where('type', 'phase_upgrade')->first();
    $this->actingAs($this->user)->get('/home')->assertOk()->assertSee('You are ready to try Goblet squat');
    $this->post("/offers/{$offer->id}/respond", ['accept' => 1])->assertRedirect('/home');
    expect($offer->fresh()->status)->toBe('accepted');
    $other = User::factory()->create();
    $other->profile()->create(['disclaimer_accepted_at' => now(), 'onboarded_at' => now()]);
    $this->actingAs($other)->post('/offers/'.Offer::first()->id.'/respond', ['accept' => 1])->assertForbidden();
});

test('riwayat penyesuaian muncul di halaman program', function () {
    $pe = $this->program->exercises()->whereHas('exercise', fn ($q) => $q->where('source_ref', 'Leg_Press'))->first();
    Adjustment::create(['user_id' => $this->user->id, 'program_id' => $this->program->id, 'program_exercise_id' => $pe->id, 'rule_id' => 'PRG-04', 'reason_code' => 'weight_up',
        'before' => ['weight' => 20, 'target_reps' => [12, 12]], 'after' => ['weight' => 30, 'target_reps' => [10, 10]], 'message_params' => ['exercise_id' => $pe->exercise_id, 'weight' => 30, 'rep_max' => 12], 'created_at' => now()]);
    $this->actingAs($this->user)->get('/program')->assertOk()->assertSee('Leg press goes up to 30 kg', false);
});

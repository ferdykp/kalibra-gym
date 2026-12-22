<?php

declare(strict_types=1);

use App\Domain\Profile\Actions\CompleteOnboarding;
use App\Domain\Profile\Data\OnboardingData;
use App\Domain\Training\Actions\EvaluateSession;
use App\Domain\Training\Actions\RespondToOffer;
use App\Domain\Training\Actions\StartSession;
use App\Models\Equipment;
use App\Models\Offer;
use App\Models\Program;
use App\Models\SessionExercise;
use App\Models\User;
use App\Models\WorkoutSession;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->user = User::factory()->create();
    $this->user->profile()->create(['disclaimer_accepted_at' => now(), 'weight_kg' => 70, 'height_cm' => 175, 'birth_year' => (int) date('Y') - 30, 'sex' => 'male']);
});

function onboardAs(User $u, string $level, int $days): Program
{
    return app(CompleteOnboarding::class)->handle($u, new OnboardingData('muscle', $days, 75, Equipment::where('default_common', true)->pluck('id')->all(), experience: $level));
}

test('DEL: sesi di minggu deload lebih ringan dan tidak mengubah target program', function () {
    $p = onboardAs($this->user, 'intermediate', 4);
    expect($p->deload_every)->toBe(6);
    $pe = $p->exercises()->where('status', 'active')->with('slot')->get()->first(fn ($e) => $e->slot->code === 'U1');
    $pe->update(['working_weight_kg' => 40]);
    $p->update(['counted_sessions' => 20]); // minggu ke-6

    $s = app(StartSession::class)->handle($this->user->fresh(), (string) Str::uuid(), CarbonImmutable::now());
    $se = $s->exercises()->where('program_exercise_id', $pe->id)->first();
    expect($s->deload)->toBeTrue()->and($se->sets_planned)->toBe($pe->sets - 1)->and($se->target_weight_kg)->toBe(36.0);

    foreach (range(1, $se->sets_planned) as $n) {
        $se->sets()->create(['uuid' => (string) Str::uuid(), 'user_id' => $this->user->id, 'set_no' => $n, 'kind' => 'working', 'client_at' => now(), 'weight_kg' => 36, 'reps' => $pe->rep_max, 'reserve' => '4_plus']);
    }
    $s->update(['status' => 'finished', 'finished_at' => now()]);
    app(EvaluateSession::class)->handle($s);
    expect($pe->fresh()->working_weight_kg)->toBe(40.0); // DEL-03: tidak naik

    $this->actingAs($this->user)->getJson("/api/sessions/{$s->uuid}")->assertOk()->assertJsonPath('session.deload', true)->assertJsonPath('session.experienced', true);
});

test('pemula tidak punya deload', function () {
    expect(onboardAs($this->user, 'none', 3)->deload_every)->toBeNull();
});

test('VAR-01: aksesori yang sudah 8 kali ditawarkan gerakan lain sekali; diterima → diganti', function () {
    $p = onboardAs($this->user, 'novice', 3);
    $pe = $p->exercises()->where('status', 'active')->with('slot')->get()->first(fn ($e) => $e->slot->position === 6 && $e->slot->session_type === 'A');
    $pe->update(['working_weight_kg' => 5]);
    foreach (range(1, 8) as $i) {
        $old = WorkoutSession::create(['uuid' => (string) Str::uuid(), 'user_id' => $this->user->id, 'program_id' => $p->id, 'sequence_no' => $i, 'session_type' => 'A', 'phase' => 2, 'status' => 'finished', 'started_at' => now()->subDays(30 - $i), 'finished_at' => now()->subDays(30 - $i), 'evaluated_at' => now()]);
        SessionExercise::create(['workout_session_id' => $old->id, 'user_id' => $this->user->id, 'program_exercise_id' => $pe->id, 'exercise_id' => $pe->exercise_id, 'movement_slot_id' => $pe->movement_slot_id, 'position' => 6, 'measure_type' => 'weight_reps', 'sets_planned' => 2, 'rep_min' => 8, 'rep_max' => 12, 'target_reps' => [8, 8], 'rest_seconds' => 60, 'status' => 'done']);
    }
    $p->update(['next_sequence_no' => 9]);
    $s = app(StartSession::class)->handle($this->user->fresh(), (string) Str::uuid(), CarbonImmutable::now());
    $se = $s->exercises()->where('program_exercise_id', $pe->id)->firstOrFail();
    $se->sets()->create(['uuid' => (string) Str::uuid(), 'user_id' => $this->user->id, 'set_no' => 1, 'kind' => 'working', 'client_at' => now(), 'weight_kg' => 5, 'reps' => 10, 'reserve' => '2_3']);
    $s->update(['status' => 'finished', 'finished_at' => now()]);
    app(EvaluateSession::class)->handle($s);

    $offer = Offer::where('program_exercise_id', $pe->id)->where('type', 'accessory_rotate')->firstOrFail();
    expect(Offer::where('type', 'accessory_rotate')->count())->toBe(1)->and($offer->payload['alternatives'])->not->toBeEmpty();
    $this->actingAs($this->user)->get('/home')->assertOk()->assertSee('Want to try a different movement');

    app(RespondToOffer::class)->handle($offer, true, $offer->payload['alternatives'][0]);
    expect($pe->fresh()->status)->toBe('replaced');
});

test('Beranda: panduan nutrisi dari profil; Library: filter bagian tubuh', function () {
    onboardAs($this->user, 'none', 3);
    $this->user->profile->update(['weight_kg' => 70, 'height_cm' => 175, 'birth_year' => (int) date('Y') - 30, 'sex' => 'male']);
    $this->actingAs($this->user->fresh())->get('/home')->assertOk()->assertSee('Daily nutrition')->assertSee('125')->assertSee('2,650');

    $lower = $this->get('/library?region=lower')->assertOk()->viewData('exercises');
    $cardio = $this->get('/library?region=cardio')->viewData('exercises');
    expect($lower->total())->toBeGreaterThan(50)
        ->and($cardio->getCollection()->every(fn ($e) => $e->category === 'cardio'))->toBeTrue();
});

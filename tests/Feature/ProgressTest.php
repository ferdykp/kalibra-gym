<?php

declare(strict_types=1);

use App\Domain\Profile\Actions\CompleteOnboarding;
use App\Domain\Profile\Data\OnboardingData;
use App\Domain\Progress\Queries\ProgressQueries;
use App\Models\Equipment;
use App\Models\User;
use App\Models\WorkoutSession;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->user = pgUser();
});

function pgUser(): User
{
    $u = User::factory()->create();
    $u->profile()->create(['disclaimer_accepted_at' => now()]);
    app(CompleteOnboarding::class)->handle($u, new OnboardingData('muscle', 3, 60, Equipment::where('default_common', true)->pluck('id')->all()));

    return $u->fresh();
}

function pgSession($test, string $startedAt, float $weight): string
{
    $snap = $test->actingAs($test->user)->postJson('/api/sessions', ['client_uuid' => (string) Str::uuid()])->json();
    $se = collect($snap['exercises'])->first(fn ($e) => $e['exercise']['name'] === 'Leg press');
    $mk = fn (string $type, array $p) => ['op_id' => (string) Str::uuid(), 'type' => $type, 'at' => now()->toIso8601String(), 'payload' => $p];
    $ops = [$mk('calibration_completed', ['session_exercise_id' => $se['id'], 'working_weight_kg' => $weight])];
    foreach ([1, 2] as $n) {
        $ops[] = $mk('set_upserted', ['set_uuid' => (string) Str::uuid(), 'session_exercise_id' => $se['id'], 'set_no' => $n, 'kind' => 'working', 'weight_kg' => $weight, 'reps' => 10, 'reserve' => '2_3']);
    }
    foreach (collect($snap['exercises'])->where('exercise.name', '!=', 'Leg press') as $e) {
        foreach (range(1, $e['sets_planned']) as $n) {
            $ops[] = $mk('set_upserted', ['set_uuid' => (string) Str::uuid(), 'session_exercise_id' => $e['id'], 'set_no' => $n, 'kind' => 'working', 'weight_kg' => $e['measure_type'] === 'weight_reps' ? 10 : null, 'reps' => 10, 'reserve' => '2_3']);
        }
    }
    $ops[] = $mk('session_finished', []);
    $test->postJson("/api/sessions/{$snap['session']['uuid']}/sync", ['ops' => $ops])->assertOk();
    WorkoutSession::where('uuid', $snap['session']['uuid'])->update(['started_at' => $startedAt, 'finished_at' => $startedAt]);

    return $snap['session']['uuid'];
}

test('halaman progres kosong sebelum ada sesi', function () {
    $this->actingAs($this->user)->get('/progress')->assertOk();
    $this->get('/progress/exercise/leg-press')->assertNotFound();
});

test('progres: daftar, detail dengan grafik dan kalimat ringkas, riwayat', function () {
    $first = pgSession($this, now()->subDays(10)->toDateTimeString(), 20);
    $this->program = $this->user->activeProgram;
    // sesi kedua: beban naik 30 (set beban dari program exercise langsung)
    $this->user->activeProgram->exercises()->whereHas('exercise', fn ($q) => $q->where('source_ref', 'Leg_Press'))->update(['working_weight_kg' => 30]);
    $this->user->activeProgram->update(['next_sequence_no' => 3]); // kembali ke Sesi A
    $second = pgSession($this, now()->subDays(3)->toDateTimeString(), 30);

    $this->get('/progress')->assertOk()->assertSee('Leg press')->assertSee('Personal records')->assertSee('Consistency');
    $this->get('/progress/exercise/leg-press')->assertOk()->assertSee('Weight went up from 20 kg to 30 kg')->assertSee('Last sets');
    $this->get('/progress/history')->assertOk()->assertSee('Full Body 1');
    $this->get("/progress/session/{$second}")->assertOk()->assertSee('Leg press');
});

test('riwayat sesi pengguna lain ditolak', function () {
    $uuid = pgSession($this, now()->toDateTimeString(), 20);
    $other = pgUser();
    $this->actingAs($other)->get("/progress/session/{$uuid}")->assertForbidden();
    $this->get('/progress/exercise/leg-press')->assertNotFound(); // data pengguna lain tidak bocor
});

test('PRG-10: estimasi 1RM Epley dari set kerja terbaik (≤ batas repetisi)', function () {
    expect(ProgressQueries::epley(100, 1))->toBe(100.0)
        ->and(ProgressQueries::epley(30, 10))->toBe(40.0)
        ->and(ProgressQueries::epley(62.5, 5))->toBe(73.0);

    pgSession($this, now()->subDay()->toDateTimeString(), 30);
    $this->actingAs($this->user)->get('/progress')->assertOk()->assertSee('Est. 1RM 40 kg');
});

test('kalender menandai hari latihan di bulan berjalan dan bisa dinavigasi', function () {
    pgSession($this, now()->toDateTimeString(), 20);
    $cal = app(ProgressQueries::class)->calendar($this->user->fresh());
    expect(array_values($cal['days']))->toBe(['counted']);

    $this->actingAs($this->user)->get('/progress?month=2020-01')->assertOk()->assertSee('January 2020');
    $this->get('/progress?month=bukan-bulan')->assertOk(); // format salah → bulan berjalan
});

test('US-32: catat berat badan sekali per hari, ikut jadi berat profil, terisolasi per pengguna', function () {
    $this->actingAs($this->user)->post('/progress/body-weight', ['weight_kg' => 80.24])->assertRedirect()->assertSessionHas('status');
    $this->post('/progress/body-weight', ['weight_kg' => 79.9])->assertRedirect(); // hari yang sama → diganti
    $this->post('/progress/body-weight', ['weight_kg' => 5])->assertSessionHasErrors('weight_kg');

    expect($this->user->bodyWeights()->count())->toBe(1)
        ->and($this->user->bodyWeights()->first()->weight_kg)->toBe(79.9)
        ->and($this->user->profile->fresh()->weight_kg)->toBe(79.9);

    $other = pgUser();
    expect($other->bodyWeights()->count())->toBe(0);
    $this->actingAs($other)->get('/progress')->assertOk()->assertDontSee('79.9');
});

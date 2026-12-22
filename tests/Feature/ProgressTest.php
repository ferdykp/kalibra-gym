<?php

declare(strict_types=1);

use App\Domain\Profile\Actions\CompleteOnboarding;
use App\Domain\Profile\Data\OnboardingData;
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

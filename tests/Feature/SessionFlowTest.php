<?php

declare(strict_types=1);

use App\Domain\Profile\Actions\CompleteOnboarding;
use App\Domain\Profile\Data\OnboardingData;
use App\Models\Adjustment;
use App\Models\Equipment;
use App\Models\ProgramExercise;
use App\Models\SessionExercise;
use App\Models\SetLog;
use App\Models\User;
use App\Models\WorkoutSession;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->user = makeUser();
    $this->program = $this->user->activeProgram;
});

function makeUser(): User
{
    $u = User::factory()->create();
    $u->profile()->create(['disclaimer_accepted_at' => now()]);
    app(CompleteOnboarding::class)->handle($u, new OnboardingData('muscle', 3, 60, Equipment::where('default_common', true)->pluck('id')->all()));

    return $u->fresh();
}

function op(string $type, array $payload = [], ?string $at = null): array
{
    return ['op_id' => (string) Str::uuid(), 'type' => $type, 'at' => $at ?? now()->toIso8601String(), 'payload' => $payload];
}

function startApi($test, ?User $user = null): array
{
    $user ??= $test->user;

    return $test->actingAs($user)->postJson('/api/sessions', ['client_uuid' => (string) Str::uuid()])->assertCreated()->json();
}

function workSet(int $seId, int $no, float $kg, int $reps, string $reserve = '2_3', array $extra = []): array
{
    return op('set_upserted', ['set_uuid' => (string) Str::uuid(), 'session_exercise_id' => $seId, 'set_no' => $no, 'kind' => 'working', 'weight_kg' => $kg, 'reps' => $reps, 'reserve' => $reserve] + $extra);
}

test('StartSession: snapshot benar, sesi A pertama, perlu kalibrasi', function () {
    $snap = startApi($this);
    expect($snap['session']['type'])->toBe('A')->and($snap['session']['status'])->toBe('in_progress')
        ->and($snap['exercises'])->toHaveCount(5)
        ->and($snap['exercises'][0]['exercise']['name'])->toBe('Leg press')
        ->and($snap['exercises'][0]['needs_calibration'])->toBeTrue()
        ->and($snap['exercises'][0]['start_kg'])->toEqual(20)
        ->and($snap['exercises'][0]['target_reps'])->toBe([10, 10])
        ->and($snap['session']['estimated_seconds'])->toBeGreaterThan(1500);
});

test('StartSession: resume sesi terbuka, auto-finish setelah 12 jam', function () {
    $first = startApi($this);
    $again = $this->postJson('/api/sessions', ['client_uuid' => (string) Str::uuid()])->json();
    expect($again['session']['uuid'])->toBe($first['session']['uuid']);

    WorkoutSession::query()->update(['started_at' => now()->subHours(13)]);
    $next = $this->postJson('/api/sessions', ['client_uuid' => (string) Str::uuid()])->json();
    expect($next['session']['uuid'])->not->toBe($first['session']['uuid'])->and($next['session']['type'])->toBe('B');
    expect(WorkoutSession::where('uuid', $first['session']['uuid'])->value('status'))->toBe('auto_finished');
});

test('StartSession: GapPolicy memotong beban setelah jeda 12 hari', function () {
    $this->program->exercises()->where('measure_type', 'weight_reps')->update(['working_weight_kg' => 40, 'min_kg' => 20, 'step_kg' => 10]);
    $this->program->update(['last_session_finished_at' => now()->subDays(12), 'next_sequence_no' => 2]);
    $snap = startApi($this);
    expect($snap['session']['gap_policy'])->toBe('small')->and($snap['session']['gap_days'])->toBe(12);
    $first = collect($snap['exercises'])->firstWhere('measure_type', 'weight_reps');
    expect($first['target_weight_kg'])->toBeLessThan(40.0);
    expect(Adjustment::where('rule_id', 'ADJ-06')->exists())->toBeTrue();
});

test('Sync: op berurutan, dobel diabaikan, set dengan at lebih baru menang', function () {
    $snap = startApi($this);
    $uuid = $snap['session']['uuid'];
    $se = $snap['exercises'][3]['id']; // glute bridge (bodyweight)
    $setUuid = (string) Str::uuid();
    $mk = fn (int $reps, string $at) => op('set_upserted', ['set_uuid' => $setUuid, 'session_exercise_id' => $se, 'set_no' => 1, 'kind' => 'working', 'reps' => $reps, 'reserve' => '2_3'], $at);

    $newer = $mk(12, '2026-12-22T10:05:00+07:00');
    $older = $mk(9, '2026-12-22T10:01:00+07:00');
    $r = $this->postJson("/api/sessions/{$uuid}/sync", ['ops' => [$newer, $older, $newer]])->assertOk()->json('results');
    expect(array_column($r, 'result'))->toBe(['applied', 'skipped', 'skipped'])->and($r[2]['duplicate'])->toBeTrue();
    expect(SetLog::where('uuid', $setUuid)->value('reps'))->toBe(12);
});

test('Sync: sesi pengguna lain ditolak 403', function () {
    $snap = startApi($this);
    $other = makeUser();
    $this->actingAs($other)->postJson("/api/sessions/{$snap['session']['uuid']}/sync", ['ops' => [op('session_finished')]])->assertForbidden();
    $this->getJson("/api/sessions/{$snap['session']['uuid']}")->assertForbidden();
});

test('Kalibrasi, finish, dan evaluasi: PRG-07 menulis program, adjustments; evaluasi sekali', function () {
    $snap = startApi($this);
    $uuid = $snap['session']['uuid'];
    $leg = $snap['exercises'][0];
    $ops = [op('calibration_completed', ['session_exercise_id' => $leg['id'], 'working_weight_kg' => 40.0])];
    // semua set kerja semua exercise
    foreach ($snap['exercises'] as $e) {
        for ($i = 1; $i <= $e['sets_planned']; $i++) {
            $ops[] = workSet($e['id'], $i, $e['measure_type'] === 'weight_reps' ? 40.0 : 0.0, 10, '4_plus');
        }
    }
    $ops[] = op('session_finished', ['finished_at' => now()->toIso8601String()]);
    $res = $this->postJson("/api/sessions/{$uuid}/sync", ['ops' => $ops])->assertOk()->json();

    expect($res['session'])->toBe(['status' => 'finished', 'evaluated' => true])->and($res['summary']['counted'])->toBeTrue();
    $this->program->refresh();
    expect($this->program->counted_sessions)->toBe(1)->and($this->program->next_sequence_no)->toBe(2);
    $pe = ProgramExercise::find($leg['id'] ? SessionExercise::find($leg['id'])->program_exercise_id : 0);
    expect($pe->working_weight_kg)->toBe(40.0)->and($pe->target_reps)->toBe([11, 11]);
    expect(Adjustment::where('program_exercise_id', $pe->id)->where('rule_id', 'PRG-07')->where('reason_code', 'reps_up')->count())->toBe(1);

    // finish dobel + evaluasi ulang tidak menggandakan
    $this->postJson("/api/sessions/{$uuid}/sync", ['ops' => [op('session_finished')]])->assertOk();
    expect($this->program->fresh()->counted_sessions)->toBe(1)->and(Adjustment::where('program_exercise_id', $pe->id)->count())->toBe(1);
});

test('sesi di bawah 50% tidak dihitung tapi memajukan urutan A/B (STR-05)', function () {
    $snap = startApi($this);
    $e = $snap['exercises'][0];
    $this->postJson("/api/sessions/{$snap['session']['uuid']}/sync", ['ops' => [workSet($e['id'], 1, 20, 10), op('session_finished')]])->assertOk();
    $p = $this->program->fresh();
    expect($p->counted_sessions)->toBe(0)->and($p->next_sequence_no)->toBe(2);
});

test('PainFlow: exercise_skipped(pain) + preference_set(avoid) memilih ulang slot', function () {
    $snap = startApi($this);
    $uuid = $snap['session']['uuid'];
    $leg = $snap['exercises'][0];
    $legExerciseId = $leg['exercise']['id'];
    $this->postJson("/api/sessions/{$uuid}/sync", ['ops' => [
        op('exercise_skipped', ['session_exercise_id' => $leg['id'], 'reason' => 'pain']),
        op('preference_set', ['exercise_id' => $legExerciseId, 'status' => 'avoid']),
    ]])->assertOk();

    expect($this->user->exercisePreferences()->where('exercise_id', $legExerciseId)->value('status'))->toBe('avoid');
    $active = $this->program->exercises()->where('status', 'active')->whereHas('slot', fn ($q) => $q->where('code', 'A1'))->first();
    expect($active->exercise->source_ref)->toBe('Bodyweight_Squat');
});

test('ganti exercise dalam sesi: baru perlu kalibrasi, lama swapped', function () {
    $snap = startApi($this);
    $leg = $snap['exercises'][0];
    $alt = $leg['alternatives'][0]['id'];
    $r = $this->postJson("/api/sessions/{$snap['session']['uuid']}/sync", ['ops' => [op('exercise_swapped', ['session_exercise_id' => $leg['id'], 'new_exercise_id' => $alt, 'reason' => 'user'])]])->assertOk()->json('results.0');
    expect($r['new_session_exercise']['needs_calibration'] ?? null)->not->toBeNull();
    expect(SessionExercise::find($leg['id'])->status)->toBe('swapped');
});

test('dua pengguna: sesi dan program tidak bercampur', function () {
    $a = startApi($this);
    $b = startApi($this, makeUser());
    expect($a['session']['uuid'])->not->toBe($b['session']['uuid']);
    expect(WorkoutSession::count())->toBe(2);
});

test('halaman sesi hanya untuk pemilik', function () {
    $snap = startApi($this);
    $this->get('/session/'.$snap['session']['uuid'])->assertOk();
    $this->actingAs(makeUser())->get('/session/'.$snap['session']['uuid'])->assertForbidden();
});

test('batalkan sesi baru: sesi dihapus, urutan A/B tidak bergeser, bisa mulai lagi', function () {
    $snap = startApi($this);
    $uuid = $snap['session']['uuid'];
    $res = $this->postJson("/api/sessions/{$uuid}/sync", ['ops' => [op('session_cancelled')]])->assertOk()->json();

    expect($res['session']['status'])->toBe('cancelled')->and($res['results'][0]['result'])->toBe('applied');
    expect(WorkoutSession::where('uuid', $uuid)->exists())->toBeFalse()->and(SessionExercise::count())->toBe(0);
    expect($this->program->fresh()->next_sequence_no)->toBe(1)->and($this->program->fresh()->counted_sessions)->toBe(0);

    // kirim ulang op yang sama (klien belum tahu) → 404, bukan error server
    $this->postJson("/api/sessions/{$uuid}/sync", ['ops' => [op('session_cancelled')]])->assertNotFound();
    expect(startApi($this)['session']['type'])->toBe('A');
});

test('batalkan sesi ditolak kalau sudah ada set, kalibrasi, atau exercise dilewati', function () {
    foreach ([
        fn ($e) => workSet($e[0]['id'], 1, 20, 10),
        fn ($e) => op('calibration_completed', ['session_exercise_id' => $e[0]['id'], 'working_weight_kg' => 20.0]),
        fn ($e) => op('exercise_skipped', ['session_exercise_id' => $e[0]['id'], 'reason' => 'user']),
    ] as $make) {
        $snap = startApi($this);
        $uuid = $snap['session']['uuid'];
        $this->postJson("/api/sessions/{$uuid}/sync", ['ops' => [$make($snap['exercises'])]])->assertOk();
        $this->postJson("/api/sessions/{$uuid}/sync", ['ops' => [op('session_cancelled')]])->assertStatus(422);
        expect(WorkoutSession::where('uuid', $uuid)->exists())->toBeTrue();
        $this->postJson("/api/sessions/{$uuid}/sync", ['ops' => [op('session_finished')]])->assertOk(); // tutup supaya bisa mulai lagi
    }
});

test('batalkan sesi milik pengguna lain ditolak 403 dan sesi selesai tidak bisa dibatalkan', function () {
    $snap = startApi($this);
    $uuid = $snap['session']['uuid'];
    $this->actingAs(makeUser())->postJson("/api/sessions/{$uuid}/sync", ['ops' => [op('session_cancelled')]])->assertForbidden();
    expect(WorkoutSession::where('uuid', $uuid)->exists())->toBeTrue();

    $this->actingAs($this->user)->postJson("/api/sessions/{$uuid}/sync", ['ops' => [op('session_finished')]])->assertOk();
    $this->postJson("/api/sessions/{$uuid}/sync", ['ops' => [op('session_cancelled')]])->assertStatus(422);
    expect(WorkoutSession::where('uuid', $uuid)->exists())->toBeTrue();
});

test('akhiri latihan lebih awal menyimpan data dan memajukan urutan', function () {
    $snap = startApi($this);
    $e = $snap['exercises'][0];
    $res = $this->postJson("/api/sessions/{$snap['session']['uuid']}/sync", ['ops' => [workSet($e['id'], 1, 20, 10), op('session_finished')]])->assertOk()->json();
    expect($res['session']['status'])->toBe('finished')->and($res['summary']['counted'])->toBeFalse();
    expect($this->program->fresh()->next_sequence_no)->toBe(2);
});

test('catatan exercise lewat sync dan halaman Program; muncul di snapshot sesi', function () {
    $snap = startApi($this);
    $exId = $snap['exercises'][0]['exercise']['id'];
    $this->postJson("/api/sessions/{$snap['session']['uuid']}/sync", ['ops' => [op('note_set', ['exercise_id' => $exId, 'note' => 'Kursi posisi 4'])]])->assertOk();
    expect($this->getJson("/api/sessions/{$snap['session']['uuid']}")->json('exercises.0.note'))->toBe('Kursi posisi 4');

    $pe = $this->program->exercises()->where('exercise_id', $exId)->first();
    $this->post("/program/exercises/{$pe->id}/note", ['note' => ''])->assertRedirect('/program');
    expect($this->user->exerciseNotes()->count())->toBe(0);
    $this->post("/program/exercises/{$pe->id}/note", ['note' => 'Pegangan lebar'])->assertRedirect('/program');
    $this->get('/program')->assertSee('Pegangan lebar');
    $this->actingAs(makeUser())->post("/program/exercises/{$pe->id}/note", ['note' => 'x'])->assertForbidden();
});

test('ringkasan berisi sesi berikutnya dan perbandingan dengan sesi sebelumnya', function () {
    $run = function (float $kg, int $reps) {
        $snap = startApi($this);
        $e = collect($snap['exercises'])->firstWhere('exercise.name', 'Plank') ?? $snap['exercises'][4];
        $ops = [workSet($e['id'], 1, 0, $reps), workSet($e['id'], 2, 0, $reps), op('session_finished')];

        return $this->postJson("/api/sessions/{$snap['session']['uuid']}/sync", ['ops' => $ops])->assertOk()->json('summary');
    };
    $run(0, 20);
    WorkoutSession::query()->update(['started_at' => now()->subDays(2)]);
    $this->program->refresh()->update(['next_sequence_no' => 3]);
    $sum = $run(0, 30);
    expect($sum['next']['name'])->toBe('Full Body 2')
        ->and(collect($sum['comparisons'])->firstWhere('name', 'Plank')['reps_delta'])->toBe(20);
});

<?php

declare(strict_types=1);

use App\Domain\Program\Queries\ProgramOverview;
use App\Domain\Program\Queries\WeekSchedule;
use App\Models\Adjustment;
use App\Models\Exercise;
use App\Models\Routine;
use App\Models\SessionExercise;
use App\Models\WorkoutSession;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->user = pgUser();
    $this->legPress = Exercise::where('source_ref', 'Leg_Press')->firstOrFail();
    $this->plank = Exercise::where('is_active', true)->where('equipment_category', 'Bodyweight')->firstOrFail();
});

function routinePayload(array $ids): array
{
    return ['name' => 'Leg day', 'exercises' => array_map(fn ($id) => ['exercise_id' => $id, 'sets' => 3, 'reps' => 8, 'rest_seconds' => 120], $ids)];
}

function syncOps($test, string $uuid, array $ops): void
{
    $mk = fn (array $o) => ['op_id' => (string) Str::uuid(), 'at' => now()->toIso8601String()] + $o;
    $test->postJson("/api/sessions/{$uuid}/sync", ['ops' => array_map($mk, $ops)])->assertOk();
}

test('CUS-01: buat, ubah, hapus rutinitas; validasi dan batas pemilik', function () {
    $this->actingAs($this->user)->get('/routines')->assertOk()->assertSee('No custom workouts yet.');
    $this->get('/routines/create?exercise='.$this->legPress->id)->assertOk()->assertSee('Leg press');

    $this->post('/routines', ['name' => 'x', 'exercises' => []])->assertSessionHasErrors('exercises');
    $this->post('/routines', routinePayload([$this->legPress->id, $this->plank->id]))->assertRedirect('/routines');
    $r = $this->user->routines()->firstOrFail();
    expect($r->exercises()->pluck('exercise_id')->all())->toBe([$this->legPress->id, $this->plank->id]);

    $this->put("/routines/{$r->id}", routinePayload([$this->plank->id]))->assertRedirect();
    expect($r->exercises()->count())->toBe(1);
    $this->get('/routines')->assertSee('Leg day')->assertSee('3 × 8');

    $other = pgUser();
    $this->actingAs($other)->get("/routines/{$r->id}/edit")->assertForbidden();
    $this->put("/routines/{$r->id}", routinePayload([$this->legPress->id]))->assertForbidden();
    $this->post("/routines/{$r->id}/start")->assertForbidden();
    $this->delete("/routines/{$r->id}")->assertForbidden();

    $this->actingAs($this->user)->delete("/routines/{$r->id}")->assertRedirect();
    expect(Routine::count())->toBe(0);
});

test('CUS-02..05: sesi bebas dicatat dengan PR tapi tidak mengubah program', function () {
    pgSession($this, now()->subDays(2)->toDateTimeString(), 40); // sesi program: Leg press 40 kg
    $program = $this->user->activeProgram()->first();
    $before = $program->only(['next_sequence_no', 'counted_sessions', 'last_session_finished_at', 'current_phase']);
    $peBefore = $program->exercises()->where('exercise_id', $this->legPress->id)->first()->only(['working_weight_kg', 'target_reps']);

    $this->actingAs($this->user)->post('/routines', routinePayload([$this->legPress->id, $this->plank->id]));
    $r = $this->user->routines()->firstOrFail();
    $this->post("/routines/{$r->id}/start")->assertRedirect();
    $s = WorkoutSession::where('kind', 'free')->firstOrFail();
    expect($s->sequence_no)->toBeNull()->and($s->routine_id)->toBe($r->id);
    $this->get("/session/{$s->uuid}")->assertOk();
    $this->get('/home')->assertOk(); // Beranda tetap tampil saat sesi bebas aktif

    $snap = $this->getJson("/api/sessions/{$s->uuid}")->assertOk()->json();
    expect($snap['session']['free'])->toBeTrue()->and($snap['session']['name'])->toBe('Leg day');
    $leg = collect($snap['exercises'])->firstWhere('exercise.id', $this->legPress->id);
    expect($leg['target_weight_kg'])->toEqual(40)->and($leg['needs_calibration'])->toBeFalse()
        ->and($leg['step_kg'])->not->toBeNull()->and($leg['alternatives'])->toBe([]);

    // mulai lagi saat masih aktif → sesi yang sama
    $this->post("/routines/{$r->id}/start");
    expect(WorkoutSession::where('kind', 'free')->count())->toBe(1);

    $ops = [];
    foreach ([1, 2, 3] as $n) {
        $ops[] = ['type' => 'set_upserted', 'payload' => ['set_uuid' => (string) Str::uuid(), 'session_exercise_id' => $leg['id'], 'set_no' => $n, 'kind' => 'working', 'weight_kg' => 45, 'reps' => 8, 'reserve' => '2_3']];
    }
    $ops[] = ['type' => 'session_finished', 'payload' => []];
    syncOps($this, $s->uuid, $ops);

    $s->refresh();
    expect($s->status)->toBe('finished')->and($s->counted)->toBeFalse()->and($s->evaluated_at)->not->toBeNull();
    $se = SessionExercise::where('workout_session_id', $s->id)->where('exercise_id', $this->legPress->id)->first();
    expect($se->performed_weight_kg)->toEqual(45)->and($se->is_pr)->toBeTrue()
        ->and($program->exercises()->where('exercise_id', $this->legPress->id)->value('best_weight_kg'))->toEqual(45);

    $program->refresh();
    expect($program->only(array_keys($before)))->toEqual($before)
        ->and($program->exercises()->where('exercise_id', $this->legPress->id)->first()->only(['working_weight_kg', 'target_reps']))->toEqual($peBefore) // target tidak berubah; hanya rekor
        ->and(Adjustment::where('workout_session_id', $s->id)->count())->toBe(0);

    $summary = $this->getJson("/api/sessions/{$s->uuid}")->json('summary');
    expect($summary['title'])->toContain('Custom workout done');
    $this->get('/progress')->assertOk()->assertSee('Custom workout');
});

test('CUS-04: exercise berbeban tanpa riwayat minta beban pertama', function () {
    $this->actingAs($this->user)->post('/routines', routinePayload([$this->legPress->id]));
    $this->post('/routines/'.$this->user->routines()->value('id').'/start');
    $snap = $this->getJson('/api/sessions/'.WorkoutSession::where('kind', 'free')->value('uuid'))->json();
    expect($snap['exercises'][0]['needs_calibration'])->toBeTrue()->and($snap['exercises'][0]['target_weight_kg'])->toBeNull();
});

test('CUS-01: salin sesi program jadi rutinitas; jenis sesi tak dikenal ditolak', function () {
    $this->actingAs($this->user)->post('/routines/from-program/A')->assertRedirect();
    $r = $this->user->routines()->with('exercises')->firstOrFail();
    $program = $this->user->activeProgram;
    $expected = app(ProgramOverview::class)->exercises($program, 'A')->pluck('exercise_id')->all();
    expect($r->name)->toBe('Full Body 1 (custom)')->and($r->exercises->pluck('exercise_id')->all())->toBe($expected);

    $this->post('/routines/from-program/C')->assertNotFound(); // full body hanya A/B
    $this->post('/routines/from-program/Z')->assertNotFound();
    $this->get('/program')->assertOk()->assertSee('Copy as custom workout');
});

test('Beranda menampilkan custom workouts dengan tombol mulai; ringkasan program menyapa dengan nama', function () {
    $this->actingAs($this->user)->get('/home')->assertOk()->assertDontSee('Custom workouts');
    $this->post('/routines', routinePayload([$this->legPress->id]));
    $this->get('/home')->assertOk()->assertSee('Leg day')->assertSee(route('routines.start', $this->user->routines()->first()));
    $first = Str::of($this->user->name)->before(' ');
    $this->get('/program/summary')->assertOk()->assertSee("{$first}, your program is ready", false);
});

test('CUS-05: sesi bebas hari ini tidak membuat sesi program hari ini dianggap selesai', function () {
    $this->actingAs($this->user)->post('/routines', routinePayload([$this->legPress->id]));
    $this->post('/routines/'.$this->user->routines()->value('id').'/start');
    $s = WorkoutSession::where('kind', 'free')->firstOrFail();
    syncOps($this, $s->uuid, [['type' => 'session_finished', 'payload' => []]]);

    $u = $this->user->fresh();
    $sched = app(WeekSchedule::class)->build($u, $u->activeProgram);
    expect($sched['today_done'])->toBeFalse();
});

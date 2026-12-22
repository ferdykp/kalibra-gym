<?php

declare(strict_types=1);

use App\Domain\Profile\Actions\CompleteOnboarding;
use App\Domain\Profile\Data\OnboardingData;
use App\Domain\Progress\Queries\ProgressQueries;
use App\Models\Achievement;
use App\Models\Equipment;
use App\Models\Program;
use App\Models\User;
use App\Models\WorkoutSession;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $u = User::factory()->create();
    $u->profile()->create(['disclaimer_accepted_at' => now()]);
    app(CompleteOnboarding::class)->handle($u, new OnboardingData('muscle', 3, 60, Equipment::where('default_common', true)->pluck('id')->all(), [], null, null, null, [1, 3, 5]));
    $this->user = $u->fresh();
});

function p5Session($test): array
{
    $snap = $test->actingAs($test->user)->postJson('/api/sessions', ['client_uuid' => (string) Str::uuid()])->json();
    $mk = fn (string $type, array $p = []) => ['op_id' => (string) Str::uuid(), 'type' => $type, 'at' => now()->toIso8601String(), 'payload' => $p];
    $ops = [];
    foreach ($snap['exercises'] as $e) {
        if ($e['needs_calibration']) {
            $ops[] = $mk('calibration_completed', ['session_exercise_id' => $e['id'], 'working_weight_kg' => 20.0]);
        }
        foreach (range(1, $e['sets_planned']) as $n) {
            $ops[] = $mk('set_upserted', ['set_uuid' => (string) Str::uuid(), 'session_exercise_id' => $e['id'], 'set_no' => $n, 'kind' => 'working', 'weight_kg' => $e['measure_type'] === 'weight_reps' ? 20 : null, 'reps' => 10, 'reserve' => '2_3']);
        }
    }
    $ops[] = $mk('session_finished');

    return $test->postJson("/api/sessions/{$snap['session']['uuid']}/sync", ['ops' => $ops])->assertOk()->json();
}

test('navigasi (T11): 4 tab di HP termasuk Library, Profile di pojok kanan atas; halaman rutinitas menandai tab Program', function () {
    $html = $this->actingAs($this->user)->get('/home')->assertOk()->getContent();
    expect($html)->toContain('grid-cols-4')->toContain('href="'.route('library').'"')->toMatch('#href="'.preg_quote(route('profile.edit'), '#').'" aria-label="Profile"#');
    expect($this->get('/routines')->assertOk()->getContent())->toMatch('#href="'.preg_quote(route('program'), '#').'"[^>]*aria-current="page"#');
});

test('pencapaian: sesi pertama diberikan saat evaluasi dan muncul di ringkasan; tidak dobel', function () {
    $res = p5Session($this);
    expect(collect($res['summary']['achievements'])->pluck('code')->all())->toContain('first_session');
    expect(Achievement::where('user_id', $this->user->id)->where('code', 'first_session')->count())->toBe(1);
    $this->get('/progress')->assertOk()->assertSee('First step')->assertSee('Weekly volume');
    expect(Achievement::where('user_id', $this->user->id)->where('code', 'first_session')->count())->toBe(1);
});

test('volume mingguan dan rentang grafik exercise', function () {
    p5Session($this);
    $vol = app(ProgressQueries::class)->weeklyVolume($this->user);
    expect($vol)->toHaveCount(12)->and(end($vol)['volume'])->toBeGreaterThan(0);
    $this->get('/progress/exercise/leg-press?range=4')->assertOk()->assertSee('4 weeks')->assertSee('session', false);
    $this->get('/progress/exercise/leg-press')->assertSee(WorkoutSession::value('uuid')); // titik grafik bisa dibuka ke sesinya
});

test('unduh data saya: JSON berisi data pengguna sendiri tanpa password', function () {
    p5Session($this);
    $r = $this->actingAs($this->user)->get('/profile/export')->assertOk()->assertHeader('Content-Type', 'application/json; charset=utf-8');
    $data = json_decode($r->getContent(), true);
    expect($data['account']['email'])->toBe($this->user->email)->and($data['sessions'])->toHaveCount(1)
        ->and($data['profile']['training_days'])->toBe([1, 3, 5])->and($r->getContent())->not->toContain('password');
});

test('ulang program: butuh password, program lama diarsipkan dengan riwayat, program baru fase 1', function () {
    p5Session($this);
    $old = $this->user->activeProgram;
    $this->actingAs($this->user)->post('/profile/restart', ['password' => 'salah'])->assertSessionHasErrors('password', null, 'restart');
    expect(Program::where('user_id', $this->user->id)->count())->toBe(1);

    $this->post('/profile/restart', ['password' => 'password'])->assertRedirect('/program/summary');
    expect($old->fresh()->status)->toBe('archived')
        ->and($this->user->fresh()->activeProgram->id)->not->toBe($old->id)
        ->and($this->user->fresh()->activeProgram->counted_sessions)->toBe(0)
        ->and(WorkoutSession::where('program_id', $old->id)->count())->toBe(1);
});

test('tema: skrip tema dimuat sebelum halaman, pilihan tampilan ada di Profil', function () {
    $this->get('/login')->assertSee('<script src="/theme.js"></script>', false);
    expect(file_exists(public_path('theme.js')))->toBeTrue();
    $this->actingAs($this->user)->get('/profile')->assertSee('Appearance')->assertSee('System');
});

test('kolom password: tombol tampilkan/sembunyikan, syarat minimal, dan cek konfirmasi', function () {
    auth()->logout();
    $this->get('/login')->assertOk()->assertSee('Show password')->assertSee('Caps Lock is on');
    $this->get('/register')->assertOk()->assertSee('At least 8 characters')->assertSee('Passwords do not match yet')->assertSee('minlength="8"', false);
    $this->post('/register', ['name' => 'X', 'email' => 'x@example.test', 'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
});

<?php

declare(strict_types=1);

use App\Domain\Profile\Actions\CompleteOnboarding;
use App\Domain\Profile\Data\OnboardingData;
use App\Models\Equipment;
use App\Models\Offer;
use App\Models\User;
use App\Models\WorkoutSession;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->owner = azUser();
    $this->intruder = azUser();
});

function azUser(): User
{
    $u = User::factory()->create();
    $u->profile()->create(['disclaimer_accepted_at' => now()]);
    app(CompleteOnboarding::class)->handle($u, new OnboardingData('muscle', 3, 60, Equipment::where('default_common', true)->pluck('id')->all()));

    return $u->fresh();
}

test('semua rute data pengguna menolak akses ke milik pengguna lain', function () {
    $pe = $this->owner->activeProgram->exercises()->first();
    $snap = $this->actingAs($this->owner)->postJson('/api/sessions', ['client_uuid' => (string) Str::uuid()])->json();
    $uuid = $snap['session']['uuid'];
    $offer = Offer::create(['user_id' => $this->owner->id, 'program_id' => $this->owner->activeProgram->id, 'type' => 'frequency_down', 'payload' => ['from' => 3, 'to' => 2], 'status' => 'open']);

    $this->actingAs($this->intruder);
    $this->post("/program/exercises/{$pe->id}/swap", ['exercise_id' => 1])->assertForbidden();
    $this->post("/program/exercises/{$pe->id}/step", ['step_kg' => 5])->assertForbidden();
    $this->post("/offers/{$offer->id}/respond", ['accept' => 1])->assertForbidden();
    $this->get("/session/{$uuid}")->assertForbidden();
    $this->getJson("/api/sessions/{$uuid}")->assertForbidden();
    $this->postJson("/api/sessions/{$uuid}/sync", ['ops' => [['op_id' => (string) Str::uuid(), 'type' => 'session_finished', 'at' => now()->toIso8601String()]]])->assertForbidden();
    $this->get("/progress/session/{$uuid}")->assertForbidden();

    expect($offer->fresh()->status)->toBe('open')->and(WorkoutSession::where('uuid', $uuid)->value('status'))->toBe('in_progress');
});

test('tamu diarahkan ke login (web) atau ditolak 401 (API)', function () {
    $this->get('/home')->assertRedirect('/login');
    $this->get('/library')->assertRedirect('/login');
    $this->postJson('/api/sessions', ['client_uuid' => (string) Str::uuid()])->assertUnauthorized();
});

test('set_uuid milik sesi lain tidak bisa ditimpa', function () {
    $a = $this->actingAs($this->owner)->postJson('/api/sessions', ['client_uuid' => (string) Str::uuid()])->json();
    $se = $a['exercises'][3]['id'];
    $setUuid = (string) Str::uuid();
    $op = fn ($se, $uuid) => ['op_id' => (string) Str::uuid(), 'type' => 'set_upserted', 'at' => now()->toIso8601String(), 'payload' => ['set_uuid' => $uuid, 'session_exercise_id' => $se, 'set_no' => 1, 'kind' => 'working', 'reps' => 10, 'reserve' => '2_3']];
    $this->postJson("/api/sessions/{$a['session']['uuid']}/sync", ['ops' => [$op($se, $setUuid)]])->assertOk();

    $b = $this->actingAs($this->intruder)->postJson('/api/sessions', ['client_uuid' => (string) Str::uuid()])->json();
    $this->postJson("/api/sessions/{$b['session']['uuid']}/sync", ['ops' => [$op($b['exercises'][3]['id'], $setUuid)]])->assertStatus(422);
    // exercise milik sesi lain
    $this->postJson("/api/sessions/{$b['session']['uuid']}/sync", ['ops' => [$op($se, (string) Str::uuid())]])->assertStatus(422);
});

test('validasi batas angka pada sync', function () {
    $snap = $this->actingAs($this->owner)->postJson('/api/sessions', ['client_uuid' => (string) Str::uuid()])->json();
    $se = $snap['exercises'][0]['id'];
    $bad = fn (array $p) => $this->postJson("/api/sessions/{$snap['session']['uuid']}/sync", ['ops' => [['op_id' => (string) Str::uuid(), 'type' => 'set_upserted', 'at' => now()->toIso8601String(), 'payload' => $p + ['set_uuid' => (string) Str::uuid(), 'session_exercise_id' => $se, 'set_no' => 1, 'kind' => 'working']]]]);
    $bad(['weight_kg' => 900, 'reps' => 10])->assertStatus(422);
    $bad(['weight_kg' => 20, 'reps' => 101])->assertStatus(422);
    $bad(['weight_kg' => -1, 'reps' => 10])->assertStatus(422);
    $bad(['weight_kg' => 20, 'reps' => 10, 'reserve' => 'banyak'])->assertStatus(422);
    $bad(['weight_kg' => 20, 'reps' => 10, 'reserve' => '2_3'])->assertOk();
});

test('sync dibatasi 60 per menit', function () {
    $snap = $this->actingAs($this->owner)->postJson('/api/sessions', ['client_uuid' => (string) Str::uuid()])->json();
    $url = "/api/sessions/{$snap['session']['uuid']}/sync";
    for ($i = 0; $i < 60; $i++) {
        $this->postJson($url, ['ops' => []])->assertStatus(422); // ops kosong ditolak validator, tapi tetap dihitung limiter
    }
    $this->postJson($url, ['ops' => []])->assertStatus(429);
});

test('header keamanan terpasang', function () {
    $r = $this->get('/login');
    $r->assertHeader('X-Frame-Options', 'DENY')->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')->assertHeader('X-Content-Type-Options', 'nosniff');
    if (! file_exists(public_path('hot'))) {
        expect($r->headers->get('Content-Security-Policy'))->toContain("default-src 'self'")->toContain("frame-ancestors 'none'");
    }
});

test('hapus akun menghapus semua data pengguna', function () {
    $snap = $this->actingAs($this->owner)->postJson('/api/sessions', ['client_uuid' => (string) Str::uuid()])->json();
    auth()->shouldUse('web');
    $this->actingAs($this->owner)->delete('/profile', ['password' => 'password'])->assertRedirect('/');
    foreach (['users', 'user_profiles', 'programs', 'program_exercises', 'workout_sessions', 'session_exercises', 'user_equipment'] as $t) {
        expect(DB::table($t)->where($t === 'users' ? 'id' : ($t === 'program_exercises' ? 'program_id' : ($t === 'session_exercises' ? 'workout_session_id' : 'user_id')), $t === 'program_exercises' ? $this->owner->programs()->value('id') ?? 0 : ($t === 'session_exercises' ? WorkoutSession::where('uuid', $snap['session']['uuid'])->value('id') ?? 0 : $this->owner->id))->count())->toBe(0, $t);
    }
    expect(User::count())->toBe(1); // pengguna lain tetap ada
});

test('profil: ubah jadwal, equipment, hindari, dan data diri', function () {
    $this->actingAs($this->owner);
    $this->patch('/profile/schedule', ['training_days' => [2, 5], 'minutes' => 45])->assertRedirect('/profile');
    expect($this->owner->activeProgram->fresh()->days_per_week)->toBe(2)->and($this->owner->activeProgram->fresh()->session_minutes)->toBe(45);
    $this->patch('/profile/schedule', ['training_days' => [1, 2, 3, 4], 'minutes' => 45])->assertSessionHasErrors('training_days');
    expect($this->owner->profile->fresh()->training_days)->toBe([2, 5]);
    $this->patch('/profile/body', ['timezone' => 'Asia/Makassar', 'height_cm' => 170, 'weight_kg' => 65.5])->assertRedirect('/profile');
    expect($this->owner->profile->fresh()->timezone)->toBe('Asia/Makassar');
    $this->patch('/profile/equipment', ['equipment' => [Equipment::where('code', 'dumbbells')->value('id')]])->assertRedirect('/profile');
    expect($this->owner->equipment()->count())->toBe(1);
    $this->patch('/profile/avoid', ['avoid' => [1]])->assertRedirect('/profile');
    $this->get('/profile')->assertOk()->assertSee('Schedule');
});

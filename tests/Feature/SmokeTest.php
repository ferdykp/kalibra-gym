<?php

declare(strict_types=1);

use App\Domain\Profile\Actions\CompleteOnboarding;
use App\Domain\Profile\Data\OnboardingData;
use App\Domain\Training\Actions\AdvancePhase;
use App\Models\Equipment;
use App\Models\Exercise;
use App\Models\SessionExercise;
use App\Models\User;
use App\Models\WorkoutSession;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Testing\TestResponse;

/*
 * Smoke test: setiap halaman GET dibuka di beberapa kondisi pengguna.
 * Gagal bila ada error server, kunci terjemahan mentah, atau sisa placeholder ":nama" di teks yang terlihat.
 */

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

function smokeUser(string $level = 'none', int $days = 3, ?string $split = null): User
{
    $u = User::factory()->create();
    $u->profile()->create(['disclaimer_accepted_at' => now()]);
    app(CompleteOnboarding::class)->handle($u, new OnboardingData('muscle', $days, 60, Equipment::where('default_common', true)->pluck('id')->all(), experience: $level, splitPreference: $split));

    return $u->fresh();
}

function assertCleanPage(TestResponse $r, string $url): void
{
    expect($r->status())->toBeLessThan(500, "{$url} → {$r->status()}");
    if ($r->status() !== 200 || ! str_contains((string) $r->headers->get('Content-Type'), 'html')) {
        return;
    }
    $html = (string) $r->getContent();
    // teks yang terlihat saja: buang script/style lalu tag
    $text = strip_tags((string) preg_replace('#<(script|style)\b.*?</\1>#s', '', $html));
    expect($text)->not->toMatch('/\b(nav|program|progress|session|routines|profile|library|onboarding|reasons|authui|brand|pwa|messages)\.[a-z_]+(\.[a-z_0-9]+)*\b(?![a-z(])/i', "kunci terjemahan mentah di {$url}")
        ->and($text)->not->toMatch('/(?<![\w\/]):(?:name|n|count|weight|kg|min|max|sets|rest|day|days|exercise|from|to|gain|a|b)\b/', "placeholder tersisa di {$url}");
}

function crawl($test, User $u, array $extra = []): void
{
    $u = $u->fresh();
    $session = WorkoutSession::where('user_id', $u->id)->latest('id')->first();
    $routine = $u->routines()->first();
    $exercise = Exercise::where('is_active', true)->whereHas('guide')->first();
    $done = SessionExercise::where('user_id', $u->id)->whereNotNull('performed_reps')->with('exercise')->first();
    $urls = array_filter([
        '/home', '/program', '/program/summary', '/graduate', '/progress', '/progress?month=2020-02', '/progress/history',
        '/library', '/library?q=press', '/library?region=lower&equipment=Barbell&level=1&mine=1&guide=1', '/library/glossary',
        $exercise ? '/library/'.$exercise->slug : null, '/library/tidak-ada',
        '/profile', '/routines', '/routines/create', '/routines/create?exercise='.($exercise->id ?? 0),
        $routine ? "/routines/{$routine->id}/edit" : null,
        $session ? "/session/{$session->uuid}" : null, $session ? "/api/sessions/{$session->uuid}" : null,
        $session ? "/progress/session/{$session->uuid}" : null,
        $done ? '/progress/exercise/'.$done->exercise->slug : null,
        '/onboarding', '/disclaimer', ...$extra,
    ]);
    foreach ($urls as $url) {
        assertCleanPage($test->actingAs($u)->get($url), $url);
    }
    $test->actingAs($u)->get('/profile/export')->assertOk();
}

test('halaman tamu bersih', function () {
    foreach (['/login', '/register', '/forgot-password', '/offline', '/reset-password/token-palsu', '/'] as $url) {
        assertCleanPage($this->get($url), $url);
    }
});

test('pemula baru tanpa riwayat', function () {
    crawl($this, smokeUser());
});

test('pemula dengan sesi program, sesi bebas, berat badan, lalu lulus dan naik level', function () {
    $this->user = smokeUser();
    pgSession($this, now()->subDays(3)->toDateTimeString(), 40);
    $this->actingAs($this->user)->post('/progress/body-weight', ['weight_kg' => 80]);
    $legPress = Exercise::where('source_ref', 'Leg_Press')->firstOrFail();
    $this->post('/routines', ['name' => 'Legs', 'exercises' => [['exercise_id' => $legPress->id, 'sets' => 2, 'reps' => 8, 'rest_seconds' => 60]]]);
    $this->post('/routines/'.$this->user->routines()->value('id').'/start');
    crawl($this, $this->user); // sesi bebas sedang berjalan

    $s = WorkoutSession::where('kind', 'free')->firstOrFail();
    $this->postJson("/api/sessions/{$s->uuid}/sync", ['ops' => [['op_id' => (string) Str::uuid(), 'type' => 'session_finished', 'at' => now()->toIso8601String(), 'payload' => []]]])->assertOk();
    crawl($this, $this->user);

    $p = $this->user->fresh()->activeProgram;
    $p->update(['counted_sessions' => 36, 'phase_boundaries' => [6, 24, 36]]);
    app(AdvancePhase::class)->handle($p->fresh());
    crawl($this, $this->user);
    $this->actingAs($this->user->fresh())->post('/graduate/level-up')->assertRedirect('/program/summary');
    crawl($this, $this->user);
});

test('menengah PPL 3 hari, menengah Upper/Lower 4 hari, mahir 6 hari', function () {
    foreach ([['intermediate', 3, 'ppl'], ['intermediate', 4, null], ['advanced', 6, null], ['advanced', 4, 'upper_lower'], ['novice', 2, null]] as [$lvl, $days, $split]) {
        $u = smokeUser($lvl, $days, $split);
        $this->actingAs($u)->post('/session/start')->assertRedirect();
        crawl($this, $u);
    }
});

test('riwayat memakai nama sesi menurut program sesi itu dan nama rutinitas untuk sesi bebas', function () {
    $this->user = smokeUser();
    pgSession($this, now()->subDays(2)->toDateTimeString(), 40);
    $legPress = Exercise::where('source_ref', 'Leg_Press')->firstOrFail();
    $this->actingAs($this->user)->post('/routines', ['name' => 'Kaki saja', 'exercises' => [['exercise_id' => $legPress->id, 'sets' => 1, 'reps' => 8, 'rest_seconds' => 60]]]);
    $this->post('/routines/'.$this->user->routines()->value('id').'/start');
    $s = WorkoutSession::where('kind', 'free')->firstOrFail();
    $this->postJson("/api/sessions/{$s->uuid}/sync", ['ops' => [['op_id' => (string) Str::uuid(), 'type' => 'session_finished', 'at' => now()->toIso8601String(), 'payload' => []]]]);

    // naik ke menengah 4 hari (Upper/Lower): sesi lama tetap "Full Body 1"
    $this->user->profile->update(['experience' => 'intermediate', 'requested_days_per_week' => 4]);
    $this->post('/profile/restart', ['password' => 'password', 'experience' => 'intermediate']);
    expect($this->user->fresh()->activeProgram->split)->toBe('upper_lower');

    $this->get('/progress/history')->assertOk()->assertSee('Full Body 1')->assertSee('Kaki saja')->assertSee('CU')->assertDontSee('Upper Body');
    $this->get("/progress/session/{$s->uuid}")->assertOk()->assertSee('Kaki saja');
});

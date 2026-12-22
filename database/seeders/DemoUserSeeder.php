<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Console\Commands\EvaluateConsistency;
use App\Domain\Profile\Actions\CompleteOnboarding;
use App\Domain\Profile\Data\OnboardingData;
use App\Domain\Program\InsufficientEquipment;
use App\Domain\Program\Queries\WeekSchedule;
use App\Domain\Training\Actions\ApplySyncOps;
use App\Domain\Training\Actions\StartSession;
use App\Models\Equipment;
use App\Models\SessionExercise;
use App\Models\SlotCandidate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

/**
 * Akun dan data dummy (local/staging saja). Semua akun berpassword `password`.
 * Riwayat dibuat dengan menjalankan Action sungguhan (StartSession → sync ops → FinishSession → EvaluateSession),
 * jadi target, adjustments, PR, dan penawaran konsisten dengan aturan di docs/02.
 */
final class DemoUserSeeder extends Seeder
{
    public const PASSWORD = 'password';

    /** @var array<string, string> email → keterangan (ditampilkan di console) */
    public const ACCOUNTS = [
        'demo@kalibra.test' => 'Demo: 14 sessions over 5 weeks, phase 2, PRs, adjustments and upgrade offers',
        'beginner@kalibra.test' => 'Beginner: onboarding done, no workouts yet',
        'onboarding@kalibra.test' => 'Accepted the disclaimer, onboarding not filled in',
        'new@kalibra.test' => 'Just registered, disclaimer not accepted',
        'returning@kalibra.test' => 'Returning after 25 days (large-gap policy on next session)',
        'busy@kalibra.test' => 'Busy: 1 session/week, triggers a lower-frequency offer',
        'home@kalibra.test' => 'Home training: dumbbells + bench, no machines',
        'novice@kalibra.test' => 'Some experience (1–6 months): full body starting at phase 2',
        'lifter@kalibra.test' => 'Trained regularly: Upper/Lower 4 days a week, phase 3, 6 sessions logged',
        'advanced@kalibra.test' => 'Advanced: Push/Pull/Legs 5 days a week, phase 3, 7 sessions logged',
    ];

    public function run(): void
    {
        if (app()->environment(['production', 'testing'])) {
            return;
        }
        $this->seed();
        if (isset($this->command)) {
            foreach (self::ACCOUNTS as $email => $note) {
                $this->command->line("  {$email} / ".self::PASSWORD."  — {$note}");
            }
        }
    }

    /** Dipisah dari run() supaya bisa diuji di environment testing. */
    public function seed(): void
    {
        mt_srand(2026);
        $common = Equipment::where('default_common', true)->pluck('code')->all();

        $this->user('new@kalibra.test', 'Nina New', false, false);
        $this->user('onboarding@kalibra.test', 'Dina Onboarding', true, false);

        $this->user('beginner@kalibra.test', 'Ben Beginner', true, true, ['muscle', 3, 60, $common]);

        $demo = $this->user('demo@kalibra.test', 'Demo Kalibra', true, true, ['muscle', 3, 60, $common], 35);
        $this->simulate($demo, sessions: 14, firstDaysAgo: 33, spacing: [2, 2, 3]);

        $kembali = $this->user('returning@kalibra.test', 'Rita Returning', true, true, ['general', 3, 60, $common], 60);
        $this->simulate($kembali, sessions: 4, firstDaysAgo: 32, spacing: [2, 3, 2]);

        $sibuk = $this->user('busy@kalibra.test', 'Bobby Busy', true, true, ['fat_loss', 3, 45, $common], 36);
        $this->simulate($sibuk, sessions: 4, firstDaysAgo: 32, spacing: [7]);

        $this->user('novice@kalibra.test', 'Nora Novice', true, true, ['general', 3, 60, $common, 'novice']);
        $lifter = $this->user('lifter@kalibra.test', 'Leo Lifter', true, true, ['strength', 4, 75, $common, 'intermediate'], 16);
        $this->simulate($lifter, sessions: 6, firstDaysAgo: 14, spacing: [1, 2, 1, 3]);
        $advanced = $this->user('advanced@kalibra.test', 'Ava Advanced', true, true, ['muscle', 5, 75, $common, 'advanced'], 12);
        $this->simulate($advanced, sessions: 7, firstDaysAgo: 11, spacing: [1, 1, 2, 1, 1, 2]);

        $home = ['dumbbells', 'adjustable_bench', 'back_extension_bench', 'cable_station', 'treadmill'];
        try {
            $rumahan = $this->user('home@kalibra.test', 'Hana Home', true, true, ['recomposition', 2, 45, $home], 14);
            $this->simulate($rumahan, sessions: 4, firstDaysAgo: 12, spacing: [3]);
        } catch (InsufficientEquipment) {
            // kombinasi equipment tidak cukup untuk menyusun program: lewati akun ini
        }

        // Penawaran turun frekuensi untuk akun yang jarang datang
        app(EvaluateConsistency::class)->setLaravel(app());
        Artisan::call('gym:evaluate-consistency');
    }

    /** @param array{0: string, 1: int, 2: int, 3: list<string>, 4?: string}|null $plan */
    private function user(string $email, string $name, bool $disclaimer, bool $onboard, ?array $plan = null, int $startedDaysAgo = 0): User
    {
        $user = User::where('email', $email)->first();
        if ($user !== null) {
            return $user;
        }
        $user = User::create(['name' => $name, 'email' => $email, 'password' => self::PASSWORD, 'email_verified_at' => now()]);
        if ($disclaimer) {
            $user->profile()->create(['disclaimer_accepted_at' => now()->subDays($startedDaysAgo)]);
        }
        if ($onboard && $plan !== null) {
            [$goal, $days, $minutes, $codes] = $plan;
            app(CompleteOnboarding::class)->handle($user, new OnboardingData($goal, $days, $minutes, Equipment::whereIn('code', $codes)->pluck('id')->all(), [], 1998, 172, 68.5, [], $plan[4] ?? 'none'));
            $program = $user->activeProgram;
            $program->update(['started_at' => now()->subDays($startedDaysAgo)]);
            $user->profile->update(['onboarded_at' => now()->subDays($startedDaysAgo), 'training_days' => WeekSchedule::defaultDays($days)]);
        }

        return $user->fresh();
    }

    /**
     * Menjalankan sesi berurutan di masa lalu lewat Action sungguhan.
     *
     * @param  list<int>  $spacing  jeda hari antar sesi (diulang berurutan)
     */
    private function simulate(User $user, int $sessions, int $firstDaysAgo, array $spacing): void
    {
        if ($user->workoutSessions()->exists()) {
            return; // idempoten: riwayat sudah ada
        }
        $at = CarbonImmutable::now()->subDays($firstDaysAgo)->setTime(18, 30);
        foreach (range(1, $sessions) as $i) {
            $session = app(StartSession::class)->handle($user, (string) Str::uuid(), $at);
            $ops = [];
            $clock = $at->addMinutes(5);
            foreach ($session->exercises()->with('exercise')->get() as $se) {
                $clock = $clock->addMinutes(2);
                array_push($ops, ...$this->opsFor($se, $clock, $i));
                $clock = $clock->addMinutes(5);
            }
            $ops[] = $this->op('session_finished', $at->addMinutes(48), ['finished_at' => $at->addMinutes(48)->toIso8601String()]);
            app(ApplySyncOps::class)->handle($session, $ops);
            $at = $at->addDays($spacing[($i - 1) % count($spacing)]);
        }
    }

    /** @return list<array<string, mixed>> */
    private function opsFor(SessionExercise $se, CarbonImmutable $t, int $n): array
    {
        $ops = [];
        if ($se->measure_type === 'cardio') {
            return [$this->op('cardio_logged', $t, ['exercise_id' => $se->exercise_id, 'minutes' => (int) $se->cardio_minutes])];
        }
        $weight = $se->target_weight_kg;
        if ($se->measure_type === 'weight_reps' && $weight === null) { // kalibrasi di sesi pertama exercise ini
            $cand = SlotCandidate::where('movement_slot_id', $se->movement_slot_id)->where('exercise_id', $se->exercise_id)->first();
            $weight = (float) ($cand?->start_kg ?? 5) + 2 * (float) ($cand?->default_step_kg ?? 0);
            $ops[] = $this->op('calibration_completed', $t, ['session_exercise_id' => $se->id, 'working_weight_kg' => $weight, 'skipped' => false]);
        }
        $targets = $se->needs_calibration ? array_fill(0, $se->sets_planned, $se->rep_min) : $se->target_reps;
        foreach (range(1, $se->sets_planned) as $no) {
            $target = $targets[$no - 1] ?? $se->rep_min;
            $bonus = mt_rand(0, 9) < 7 ? mt_rand(0, 1) : 0; // sering melampaui target 1 repetisi
            $reps = min($se->rep_max, $target + $bonus);
            $reserve = $no === $se->sets_planned && mt_rand(0, 9) < 2 ? '0_1' : (mt_rand(0, 9) < 4 ? '4_plus' : '2_3');
            $ops[] = $this->op('set_upserted', $t->addMinutes($no * 3), [
                'set_uuid' => (string) Str::uuid(), 'session_exercise_id' => $se->id, 'set_no' => $no, 'kind' => 'working',
                'weight_kg' => $se->measure_type === 'weight_reps' ? $weight : null, 'reps' => $reps, 'reserve' => $reserve,
            ]);
        }

        return $ops;
    }

    /** @param array<string, mixed> $payload @return array<string, mixed> */
    private function op(string $type, CarbonImmutable $at, array $payload): array
    {
        return ['op_id' => (string) Str::uuid(), 'type' => $type, 'at' => $at->toIso8601String(), 'payload' => $payload];
    }
}

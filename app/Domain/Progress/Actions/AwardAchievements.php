<?php

declare(strict_types=1);

namespace App\Domain\Progress\Actions;

use App\Models\Achievement;
use App\Models\SessionExercise;
use App\Models\User;
use App\Models\WorkoutSession;
use Carbon\CarbonImmutable;

/** Memberi pencapaian yang sudah terpenuhi dan belum dimiliki. Mengembalikan kode yang baru didapat. */
final class AwardAchievements
{
    public const CODES = ['first_session', 'perfect_week', 'sessions_10', 'first_pr', 'phase_2', 'prs_5', 'sessions_25', 'phase_3', 'graduated'];

    /** @return list<string> */
    public function handle(User $user, ?WorkoutSession $session = null): array
    {
        $have = $user->achievements()->pluck('code')->all();
        $todo = array_diff(self::CODES, $have);
        if ($todo === []) {
            return [];
        }

        $counted = WorkoutSession::where('user_id', $user->id)->where('counted', true)->count();
        $prs = SessionExercise::where('user_id', $user->id)->where('is_pr', true)->count();
        $maxPhase = (int) $user->programs()->max('current_phase');
        $graduated = $user->programs()->whereNotNull('graduated_at')->exists();

        $met = [
            'first_session' => $counted >= 1,
            'sessions_10' => $counted >= 10,
            'sessions_25' => $counted >= 25,
            'first_pr' => $prs >= 1,
            'prs_5' => $prs >= 5,
            'phase_2' => $maxPhase >= 2,
            'phase_3' => $maxPhase >= 3,
            'graduated' => $graduated,
            'perfect_week' => in_array('perfect_week', $todo, true) && $this->perfectWeek($user),
        ];

        $new = [];
        foreach ($todo as $code) {
            if ($met[$code]) {
                Achievement::create(['user_id' => $user->id, 'code' => $code, 'workout_session_id' => $session?->id, 'created_at' => now()]);
                $new[] = $code;
            }
        }

        return $new;
    }

    /** Ada minggu kalender (zona waktu pengguna) dengan sesi dihitung ≥ frekuensi program. */
    private function perfectWeek(User $user): bool
    {
        $tz = $user->profile->timezone ?? 'Asia/Jakarta';
        $target = (int) ($user->activeProgram->days_per_week ?? 3);

        return WorkoutSession::where('user_id', $user->id)->where('counted', true)->get(['started_at'])
            ->groupBy(fn (WorkoutSession $s) => CarbonImmutable::instance($s->started_at)->setTimezone($tz)->format('o-W'))
            ->contains(fn ($week) => $week->count() >= $target);
    }
}

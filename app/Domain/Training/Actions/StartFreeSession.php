<?php

declare(strict_types=1);

namespace App\Domain\Training\Actions;

use App\Domain\Training\Queries\FreeExerciseProfile;
use App\Models\Routine;
use App\Models\SessionExercise;
use App\Models\User;
use App\Models\WorkoutSession;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * CUS-01..04 (docs/02 §3.12): mulai sesi bebas dari rutinitas pengguna.
 * Tidak memajukan urutan program, tidak dihitung untuk fase, target = beban terakhir exercise itu (kalau ada).
 */
final class StartFreeSession
{
    public function __construct(private FinishSession $finish, private FreeExerciseProfile $profile) {}

    public function handle(User $user, Routine $routine, string $clientUuid, ?CarbonImmutable $now = null): WorkoutSession
    {
        $now ??= CarbonImmutable::now();
        $program = $user->activeProgram ?? throw new RuntimeException('No active program');
        if ($routine->user_id !== $user->id) {
            throw new RuntimeException('Routine does not belong to user');
        }

        return DB::transaction(function () use ($user, $program, $routine, $clientUuid, $now) {
            $open = WorkoutSession::where('user_id', $user->id)->where('status', 'in_progress')->lockForUpdate()->first();
            if ($open !== null) { // satu sesi aktif per pengguna (sama dengan StartSession)
                if (! $open->started_at->lt($now->subHours(StartSession::AUTO_FINISH_HOURS))) {
                    return $open;
                }
                $this->finish->handle($open, $open->started_at->addHours(StartSession::AUTO_FINISH_HOURS)->toImmutable(), auto: true);
            }
            if ($existing = WorkoutSession::where('uuid', $clientUuid)->where('user_id', $user->id)->first()) {
                return $existing;
            }

            $session = WorkoutSession::create([
                'uuid' => $clientUuid, 'user_id' => $user->id, 'program_id' => $program->id, 'kind' => 'free', 'routine_id' => $routine->id,
                'sequence_no' => null, 'session_type' => 'F', 'phase' => $program->current_phase, 'status' => 'in_progress', 'started_at' => $now,
                'gap_policy' => 'none', 'deload' => false,
            ]);

            $planned = 0;
            $seconds = 0;
            $perSet = (int) config('training.duration.work_seconds_per_set');
            foreach ($routine->exercises()->with('exercise')->get() as $i => $re) {
                $p = $this->profile->for($re->exercise);
                $cardio = $p['measure_type'] === 'cardio';
                $last = $p['measure_type'] === 'weight_reps' ? SessionExercise::lastPerformedWeight($user->id, $re->exercise_id) : null;
                $sets = $cardio ? 1 : $re->sets;
                $session->exercises()->create([
                    'user_id' => $user->id, 'exercise_id' => $re->exercise_id, 'position' => $i + 1, 'measure_type' => $p['measure_type'],
                    'sets_planned' => $sets, 'rep_min' => $re->reps, 'rep_max' => $re->reps, 'target_weight_kg' => $last,
                    'target_reps' => array_fill(0, $sets, $re->reps), 'rest_seconds' => $cardio ? 0 : $re->rest_seconds,
                    'needs_calibration' => $p['measure_type'] === 'weight_reps' && $last === null, // CUS-04: beban pertama diisi/kalibrasi
                    'cardio_minutes' => $cardio ? $re->reps : null,
                ]);
                $planned += $cardio ? 0 : $sets;
                $seconds += $cardio ? $re->reps * 60 : $sets * ($perSet + $re->rest_seconds);
            }
            $session->update(['planned_working_sets' => $planned, 'estimated_seconds' => $seconds]);

            return $session;
        });
    }
}

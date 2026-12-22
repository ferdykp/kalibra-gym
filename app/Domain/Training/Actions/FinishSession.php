<?php

declare(strict_types=1);

namespace App\Domain\Training\Actions;

use App\Domain\Training\Rules\PhaseCalculator;
use App\Models\SetLog;
use App\Models\WorkoutSession;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** STR-03, STR-05, CUS-05. Idempoten: sesi yang sudah selesai tidak diproses ulang. */
final class FinishSession
{
    public function __construct(private PhaseCalculator $phases) {}

    public function handle(WorkoutSession $session, ?CarbonImmutable $finishedAt = null, bool $auto = false): WorkoutSession
    {
        return DB::transaction(function () use ($session, $finishedAt, $auto) {
            $session = WorkoutSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            if ($session->status !== 'in_progress') {
                return $session;
            }
            $done = SetLog::whereHas('sessionExercise', fn ($q) => $q->where('workout_session_id', $session->id))->where('kind', 'working')->count();
            $counted = ! $session->isFree() && $this->phases->isCounted($session->planned_working_sets, $done); // CUS-05
            $finishedAt ??= CarbonImmutable::now();

            $session->update([
                'status' => $auto ? 'auto_finished' : 'finished', 'finished_at' => $finishedAt, 'completed_working_sets' => $done, 'counted' => $counted,
            ]);
            if (! $session->isFree()) { // CUS-05: sesi bebas tidak mengubah urutan, fase, atau jeda program
                $program = $session->program()->lockForUpdate()->firstOrFail();
                $program->update([
                    'counted_sessions' => $program->counted_sessions + ($counted ? 1 : 0),
                    'next_sequence_no' => $program->next_sequence_no + 1,
                    'last_session_finished_at' => $finishedAt,
                ]);
            }
            $session->exercises()->where('status', 'pending')->where('measure_type', '!=', 'cardio')->whereHas('sets', fn ($q) => $q->where('kind', 'working'))->update(['status' => 'done']);

            return $session->refresh();
        });
    }
}

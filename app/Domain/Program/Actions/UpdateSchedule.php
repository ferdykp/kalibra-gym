<?php

declare(strict_types=1);

namespace App\Domain\Program\Actions;

use App\Domain\Training\Rules\PhaseCalculator;
use App\Models\Adjustment;
use App\Models\Program;
use Illuminate\Support\Facades\DB;

/** US-13, STR-06, DUR-02. Berlaku mulai sesi berikutnya. */
final class UpdateSchedule
{
    public function __construct(private PhaseCalculator $phases, private ReconcileProgram $reconcile) {}

    public function handle(Program $program, ?int $days = null, ?int $minutes = null): Program
    {
        return DB::transaction(function () use ($program, $days, $minutes) {
            $before = ['days' => $program->days_per_week, 'minutes' => $program->session_minutes];
            $days ??= $program->days_per_week;
            $minutes ??= $program->session_minutes;

            /** @var list<int> $boundaries */
            $boundaries = (array) $program->phase_boundaries;
            $new = $days === $program->days_per_week ? $boundaries : $this->phases->rebound($boundaries, $program->counted_sessions, $days);
            $program->update([
                'days_per_week' => $days, 'session_minutes' => $minutes, 'phase_boundaries' => $new,
                'current_phase' => max($program->current_phase, $this->phases->phaseFor($program->counted_sessions, $new)),
            ]);
            $program->user->profile()->update(['days_per_week' => $days, 'requested_days_per_week' => $days, 'session_minutes' => $minutes]);
            $program->load('user');
            $this->reconcile->handle($program);

            Adjustment::create([
                'user_id' => $program->user_id, 'program_id' => $program->id, 'rule_id' => 'STR-06', 'reason_code' => 'schedule_changed',
                'before' => $before, 'after' => ['days' => $days, 'minutes' => $minutes], 'message_params' => [], 'created_at' => now(),
            ]);

            return $program->refresh();
        });
    }
}

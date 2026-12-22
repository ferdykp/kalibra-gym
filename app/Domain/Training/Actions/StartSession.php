<?php

declare(strict_types=1);

namespace App\Domain\Training\Actions;

use App\Domain\Program\Queries\ProgramOverview;
use App\Domain\Training\Data\GapResult;
use App\Domain\Training\Data\Goal;
use App\Domain\Training\Data\MeasureType;
use App\Domain\Training\Data\PlanItem;
use App\Domain\Training\Data\SessionPlan;
use App\Domain\Training\Rules\DeloadPolicy;
use App\Domain\Training\Rules\DurationEstimator;
use App\Domain\Training\Rules\GapPolicy;
use App\Domain\Training\Rules\PhaseParameters;
use App\Domain\Training\Rules\SessionSequencer;
use App\Models\Adjustment;
use App\Models\ProgramExercise;
use App\Models\User;
use App\Models\WorkoutSession;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** US-17, US-25, STR-03, ADJ-06/07/10. Satu sesi aktif per pengguna. */
final class StartSession
{
    public const AUTO_FINISH_HOURS = 12;

    public function __construct(
        private SessionSequencer $sequencer,
        private GapPolicy $gap,
        private PhaseParameters $params,
        private DurationEstimator $duration,
        private ProgramOverview $overview,
        private FinishSession $finish,
        private DeloadPolicy $deload,
    ) {}

    public function handle(User $user, string $clientUuid, ?CarbonImmutable $now = null): WorkoutSession
    {
        $now ??= CarbonImmutable::now();
        $program = $user->activeProgram ?? throw new RuntimeException('Belum ada program aktif');

        return DB::transaction(function () use ($user, $program, $clientUuid, $now) {
            $program = $program->newQuery()->lockForUpdate()->findOrFail($program->id);

            $open = WorkoutSession::where('user_id', $user->id)->where('status', 'in_progress')->first();
            if ($open !== null) {
                if ($open->started_at->lt($now->subHours(self::AUTO_FINISH_HOURS))) {
                    $this->finish->handle($open, $open->started_at->addHours(self::AUTO_FINISH_HOURS)->toImmutable(), auto: true);
                    $program->refresh();
                } else {
                    return $open;
                }
            }
            if ($existing = WorkoutSession::where('uuid', $clientUuid)->where('user_id', $user->id)->first()) {
                return $existing; // POST diulang dengan uuid yang sama
            }

            $tz = $user->profile->timezone ?? 'Asia/Jakarta';
            $type = $this->sequencer->typeFor($program->next_sequence_no, count($program->sessionTypes()));
            $goal = Goal::from($program->goal);
            $last = $program->last_session_finished_at ? CarbonImmutable::instance($program->last_session_finished_at)->setTimezone($tz) : null;
            $today = $now->setTimezone($tz);

            $exercises = $this->overview->exercises($program, $type);
            $policy = 'none';
            $days = null;
            $phase1 = false;
            foreach ($exercises as $pe) {
                if ($pe->measure_type === 'weight_reps' && $pe->working_weight_kg === null) {
                    continue;
                }
                $r = $this->gap->apply($pe->toState(), $last, $today);
                $policy = $r->policy;
                $days = $r->gapDays;
                $phase1 = $r->usePhase1Params;
                if ($r->policy !== 'none' && $pe->measure_type !== 'cardio') {
                    $this->writeGapAdjustment($user->id, $pe, $r, $program->id);
                    $pe->applyState($r->state);
                    $pe->save();
                }
            }
            if ($policy === 'none' && $last !== null) {
                $days = (int) $last->startOfDay()->diffInDays($today->startOfDay(), false);
            }

            $session = WorkoutSession::create([
                'uuid' => $clientUuid, 'user_id' => $user->id, 'program_id' => $program->id, 'sequence_no' => $program->next_sequence_no,
                'session_type' => $type, 'phase' => $program->current_phase, 'status' => 'in_progress', 'started_at' => $now,
                'gap_days' => $days, 'gap_policy' => $policy, 'deload' => $isDeload = $policy === 'none' && $this->deload->isDeload($program->counted_sessions, $program->days_per_week, $program->deload_every),
            ]);

            $items = [];
            $planned = 0;
            $position = 0;
            foreach ($exercises as $pe) {
                $m = MeasureType::from($pe->measure_type);
                $p = $this->params->for($phase1 ? 1 : $program->current_phase, $pe->slot->code, $m, $goal);
                $sets = $phase1 ? $p->sets : $pe->sets;
                $rest = $phase1 ? $p->restSeconds : $pe->rest_seconds;
                $targets = $phase1 ? array_fill(0, $sets, $pe->rep_min) : $pe->target_reps;
                $weight = $pe->working_weight_kg;
                if ($isDeload && $m !== MeasureType::Cardio) { // DEL-02
                    [$sets, $weight] = $this->deload->adjust($sets, $weight, $pe->step_kg, $pe->min_kg);
                    $targets = array_slice($targets, 0, $sets);
                }
                $session->exercises()->create([
                    'user_id' => $user->id, 'program_exercise_id' => $pe->id, 'exercise_id' => $pe->exercise_id, 'movement_slot_id' => $pe->movement_slot_id,
                    'position' => ++$position, 'measure_type' => $pe->measure_type, 'sets_planned' => $sets,
                    'rep_min' => $pe->rep_min, 'rep_max' => $pe->rep_max, 'target_weight_kg' => $weight, 'target_reps' => $targets,
                    'rest_seconds' => $rest, 'warmup_sets' => $p->warmupSets, 'needs_calibration' => $pe->needsCalibration(),
                ]);
                $planned += $sets;
                $items[] = new PlanItem($pe->slot->position, $sets, $rest, $p->warmupSets);
            }
            $cardio = $this->overview->cardio($program);
            if ($cardio !== null) {
                $session->exercises()->create([
                    'user_id' => $user->id, 'program_exercise_id' => $cardio->id, 'exercise_id' => $cardio->exercise_id, 'movement_slot_id' => $cardio->movement_slot_id,
                    'position' => ++$position, 'measure_type' => 'cardio', 'sets_planned' => 1, 'rep_min' => $cardio->rep_min, 'rep_max' => $cardio->rep_max,
                    'target_reps' => $cardio->target_reps, 'rest_seconds' => 0, 'cardio_minutes' => $cardio->target_reps[0],
                ]);
            }
            $session->update([
                'planned_working_sets' => $planned,
                'estimated_seconds' => $this->duration->estimate(new SessionPlan($items, (int) ($cardio?->target_reps[0] ?? 0))),
            ]);

            return $session;
        });
    }

    private function writeGapAdjustment(int $userId, ProgramExercise $pe, GapResult $r, int $programId): void
    {
        Adjustment::create([
            'user_id' => $userId, 'program_id' => $programId, 'program_exercise_id' => $pe->id,
            'rule_id' => $r->policy === 'large' ? 'ADJ-07' : 'ADJ-06', 'reason_code' => $r->policy === 'large' ? 'gap_large' : 'gap_small',
            'before' => ['weight' => $pe->working_weight_kg, 'target_reps' => $pe->target_reps],
            'after' => ['weight' => $r->state->weightKg, 'target_reps' => $r->state->targetReps],
            'message_params' => ['days' => $r->gapDays, 'exercise_id' => $pe->exercise_id], 'created_at' => now(),
        ]);
    }
}

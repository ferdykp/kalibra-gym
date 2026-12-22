<?php

declare(strict_types=1);

namespace App\Domain\Training\Actions;

use App\Domain\Program\Actions\SwapExercise;
use App\Domain\Progress\Actions\AwardAchievements;
use App\Domain\Training\Data\Decision;
use App\Domain\Training\Data\LoggedSet;
use App\Domain\Training\Data\ReasonCode;
use App\Domain\Training\Rules\AdjustmentEngine;
use App\Domain\Training\Rules\DeloadPolicy;
use App\Domain\Training\Rules\ProgressionEngine;
use App\Models\Adjustment;
use App\Models\Offer;
use App\Models\ProgramExercise;
use App\Models\SessionExercise;
use App\Models\SetLog;
use App\Models\SlotCandidate;
use App\Models\WorkoutSession;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** 02 §5–6, ADJ-09. Dijalankan sekali per sesi (evaluated_at). */
final class EvaluateSession
{
    public function __construct(
        private ProgressionEngine $progression,
        private AdjustmentEngine $adjustment,
        private SwapExercise $swap,
        private AdvancePhase $advance,
        private AwardAchievements $achievements,
        private DeloadPolicy $deload,
    ) {}

    public function handle(WorkoutSession $session): WorkoutSession
    {
        return DB::transaction(function () use ($session) {
            $session = WorkoutSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            if ($session->status === 'in_progress' || $session->evaluated_at !== null) {
                return $session;
            }
            if ($session->isFree()) {
                return $this->evaluateFree($session);
            }
            $firstAfterGap = $session->gap_policy !== 'none';

            foreach ($session->exercises()->with(['programExercise.program.user', 'sets'])->get() as $se) {
                $pe = $se->programExercise;
                if ($pe === null || $pe->status !== 'active' || $se->measure_type === 'cardio' || in_array($se->status, ['skipped', 'swapped'], true)) {
                    continue;
                }
                if ($session->deload) { // DEL-03: catat performa, target program tidak berubah
                    $this->recordPerformance($se, $pe, $se->sets->where('kind', 'working')->sortBy('set_no')->values());

                    continue;
                }
                $this->evaluateExercise($session, $se, $pe, $firstAfterGap);
                $this->offerVariety($session, $pe);
            }

            $session->update(['evaluated_at' => now()]);
            $this->advance->handle($session->program()->firstOrFail());
            $this->achievements->handle($session->user()->firstOrFail(), $session);

            return $session->refresh();
        });
    }

    /** CUS-03: sesi bebas hanya mencatat performa dan PR (dibanding semua sesi sebelumnya); tanpa progresi, penawaran, atau fase. */
    private function evaluateFree(WorkoutSession $session): WorkoutSession
    {
        foreach ($session->exercises()->with('sets')->get() as $se) {
            $working = $se->sets->where('kind', 'working')->sortBy('set_no')->values();
            if ($se->measure_type === 'cardio' || $working->isEmpty() || in_array($se->status, ['skipped', 'swapped'], true)) {
                continue;
            }
            $performed = $this->mostUsedWeight($working);
            $best = SessionExercise::where('user_id', $session->user_id)->where('exercise_id', $se->exercise_id)->where('id', '!=', $se->id)->max('performed_weight_kg');
            $se->update([
                'performed_weight_kg' => $performed, 'performed_reps' => $working->pluck('reps')->all(),
                'is_pr' => $performed !== null && $best !== null && $performed > (float) $best, 'status' => 'done',
            ]);
            if ($performed !== null) { // rekor program ikut tahu, supaya sesi program berikutnya tidak salah menandai PR
                ProgramExercise::where('program_id', $session->program_id)->where('exercise_id', $se->exercise_id)
                    ->where(fn ($q) => $q->whereNull('best_weight_kg')->orWhere('best_weight_kg', '<', $performed))->update(['best_weight_kg' => $performed]);
            }
        }
        $session->update(['evaluated_at' => now()]);
        $this->achievements->handle($session->user()->firstOrFail(), $session);

        return $session->refresh();
    }

    /** @param Collection<int, SetLog> $working */
    private function mostUsedWeight($working): ?float
    {
        $weights = $working->pluck('weight_kg')->filter(fn ($w) => $w !== null)->map(fn ($w) => (string) $w);

        return $weights->isEmpty() ? null : (float) $weights->countBy()->sortDesc()->keys()->first();
    }

    /** VAR-01: tawarkan gerakan lain untuk slot aksesori yang sudah sering dilakukan (sekali per exercise program). */
    private function offerVariety(WorkoutSession $session, ProgramExercise $pe): void
    {
        $pe->refresh();
        if ($pe->status !== 'active' || $pe->needsCalibration()) {
            return;
        }
        $exposures = SessionExercise::where('program_exercise_id', $pe->id)->where('status', 'done')->count();
        if (! $this->deload->varietyDue($exposures, (int) $pe->slot()->value('position'))) {
            return;
        }
        if (Offer::where('program_exercise_id', $pe->id)->where('type', 'accessory_rotate')->exists()) {
            return;
        }
        $pe->setRelation('program', $pe->program()->with('user')->firstOrFail());
        $alts = $this->swap->alternatives($pe)->pluck('exercise_id')->take(3)->values()->all();
        if ($alts === []) {
            return;
        }
        Offer::create([
            'user_id' => $session->user_id, 'program_id' => $session->program_id, 'type' => 'accessory_rotate',
            'program_exercise_id' => $pe->id, 'payload' => ['alternatives' => $alts, 'exposures' => $exposures], 'status' => 'open',
        ]);
    }

    private function evaluateExercise(WorkoutSession $session, SessionExercise $se, ProgramExercise $pe, bool $firstAfterGap): void
    {
        $working = $se->sets->where('kind', 'working')->sortBy('set_no')->values();
        $sets = $working->map(fn (SetLog $s) => LoggedSet::fromArray([
            'reps' => (int) $s->reps, 'reserve' => $s->reserve, 'technique_flag' => $s->technique_flag, 'discomfort' => $s->discomfort,
        ]))->all();

        $before = $pe->toState();
        $decision = $this->adjustment->apply($this->progression->evaluate($before, $sets, $session->phase, $firstAfterGap), $sets, $session->phase);

        $this->recordPerformance($se, $pe, $working);
        if ($decision->reasonCode === ReasonCode::NotEvaluated) {
            return;
        }

        $pe->applyState($decision->state);
        $pe->save();
        Adjustment::create([
            'user_id' => $session->user_id, 'program_id' => $session->program_id, 'program_exercise_id' => $pe->id, 'workout_session_id' => $session->id,
            'rule_id' => $decision->ruleIds[array_key_last($decision->ruleIds)], 'reason_code' => $decision->reasonCode->value,
            'before' => ['weight' => $before->weightKg, 'target_reps' => $before->targetReps],
            'after' => ['weight' => $decision->state->weightKg, 'target_reps' => $decision->state->targetReps],
            'message_params' => $decision->messageParams + ['exercise_id' => $pe->exercise_id, 'rep_min' => $pe->rep_min, 'rep_max' => $pe->rep_max],
            'created_at' => now(),
        ]);
        $this->createOffer($session, $pe, $decision);
    }

    /** @param Collection<int, SetLog> $working */
    private function recordPerformance(SessionExercise $se, ProgramExercise $pe, $working): void
    {
        if ($working->isEmpty()) {
            return;
        }
        $performed = $this->mostUsedWeight($working);
        $isPr = $performed !== null && $pe->best_weight_kg !== null && $performed > $pe->best_weight_kg;
        $se->update(['performed_weight_kg' => $performed, 'performed_reps' => $working->pluck('reps')->all(), 'is_pr' => $isPr]);
        if ($performed !== null && ($pe->best_weight_kg === null || $performed > $pe->best_weight_kg)) {
            $pe->update(['best_weight_kg' => $performed]);
        }
    }

    private function createOffer(WorkoutSession $session, ProgramExercise $pe, Decision $d): void
    {
        if ($d->offer === null || Offer::where('program_exercise_id', $pe->id)->where('type', $d->offer->type)->where('status', 'open')->exists()) {
            return;
        }
        $payload = $d->offer->payload;
        if ($d->offer->type === 'swap_after_reset') {
            $payload['alternatives'] = $this->swap->alternatives($pe)->where('difficulty', '<=', $this->difficultyOf($pe))->pluck('exercise_id')->values()->all();
        } elseif ($d->offer->type === 'bodyweight_upgrade') {
            $payload['alternatives'] = $this->swap->alternatives($pe)->where('difficulty', $this->difficultyOf($pe) + 1)->pluck('exercise_id')->values()->all();
        }
        if (($payload['alternatives'] ?? [1]) === []) {
            return; // tidak ada kandidat → tidak ada penawaran
        }
        Offer::create(['user_id' => $session->user_id, 'program_id' => $session->program_id, 'type' => $d->offer->type, 'program_exercise_id' => $pe->id, 'payload' => $payload, 'status' => 'open']);
    }

    private function difficultyOf(ProgramExercise $pe): int
    {
        return (int) SlotCandidate::where('movement_slot_id', $pe->movement_slot_id)->where('exercise_id', $pe->exercise_id)->value('difficulty');
    }
}

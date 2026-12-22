<?php

declare(strict_types=1);

namespace App\Domain\Training\Actions;

use App\Domain\Program\Actions\SwapExercise;
use App\Models\Exercise;
use App\Models\SessionExercise;
use App\Models\SetLog;
use App\Models\User;
use App\Models\WorkoutSession;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * 06 §5.2–5.3. Op diproses berurutan, idempoten lewat session_sync_ops.
 * Kembalian: satu entri per op: ['op_id', 'result' => applied|skipped, ...data tambahan].
 */
final class ApplySyncOps
{
    public function __construct(private FinishSession $finish, private SwapExercise $swap, private EvaluateSession $evaluate, private CancelSession $cancel) {}

    /**
     * @param  list<array{op_id: string, type: string, at: string, payload?: array<string, mixed>}>  $ops
     * @return list<array<string, mixed>>
     */
    public function handle(WorkoutSession $session, array $ops): array
    {
        $results = [];
        foreach ($ops as $op) {
            $results[] = DB::transaction(fn () => $this->applyOne($session, $op));
        }

        return $results;
    }

    /**
     * @param  array{op_id: string, type: string, at: string, payload?: array<string, mixed>}  $op
     * @return array<string, mixed>
     */
    private function applyOne(WorkoutSession $session, array $op): array
    {
        if (DB::table('session_sync_ops')->where('op_id', $op['op_id'])->exists()) {
            return ['op_id' => $op['op_id'], 'result' => 'skipped', 'duplicate' => true];
        }
        $at = CarbonImmutable::parse($op['at'])->setTimezone(config('app.timezone')); // simpan dalam zona waktu aplikasi
        $p = $op['payload'] ?? [];
        $extra = match ($op['type']) {
            'set_upserted' => $this->setUpserted($session, $p, $at),
            'set_deleted' => $this->setDeleted($session, $p),
            'calibration_completed' => $this->calibrationCompleted($session, $p, $at),
            'exercise_swapped' => $this->exerciseSwapped($session, $p),
            'exercise_skipped' => $this->exerciseSkipped($session, $p),
            'preference_set' => $this->preferenceSet($session, $p),
            'cardio_logged' => $this->cardioLogged($session, $p),
            'note_set' => $this->noteSet($session, $p),
            'session_finished' => $this->sessionFinished($session, $p, $at),
            'session_cancelled' => $this->sessionCancelled($session),
            default => throw ValidationException::withMessages(['type' => "Unknown op type: {$op['type']}"]),
        };
        if ($op['type'] === 'session_cancelled') { // sesi sudah terhapus: tidak ada catatan op yang bisa disimpan
            return ['op_id' => $op['op_id'], 'result' => 'applied', 'cancelled' => true];
        }
        $result = ($extra['skipped'] ?? false) ? 'skipped' : 'applied';
        unset($extra['skipped']);
        DB::table('session_sync_ops')->insert(['op_id' => $op['op_id'], 'workout_session_id' => $session->id, 'type' => $op['type'], 'result' => $result, 'processed_at' => now()]);

        return ['op_id' => $op['op_id'], 'result' => $result] + $extra;
    }

    /** @param array<string, mixed> $p */
    private function sessionExercise(WorkoutSession $session, array $p): SessionExercise
    {
        return $session->exercises()->whereKey($p['session_exercise_id'] ?? 0)->first()
            ?? throw ValidationException::withMessages(['session_exercise_id' => 'Exercise is not part of this session']);
    }

    /** @param array<string, mixed> $p
     * @return array<string, mixed> */
    private function setUpserted(WorkoutSession $session, array $p, CarbonImmutable $at): array
    {
        $p = Validator::make($p, [
            'set_uuid' => 'required|uuid', 'session_exercise_id' => 'required|integer', 'set_no' => 'required|integer|between:1,20',
            'kind' => 'required|in:calibration,warmup,working', 'weight_kg' => 'nullable|numeric|between:0,500', 'reps' => 'nullable|integer|between:0,600',
            'reserve' => 'nullable|in:6_plus,4_plus,2_3,0_1', 'technique_flag' => 'nullable|boolean', 'discomfort' => 'nullable|in:none,uncomfortable,pain',
        ])->validate();
        $se = $this->sessionExercise($session, $p);
        if ($se->measure_type !== 'time' && ($p['reps'] ?? 0) > 100) { // repetisi 0–100, detik 0–600
            throw ValidationException::withMessages(['reps' => 'Repetisi maksimal 100']);
        }
        $existing = SetLog::where('uuid', $p['set_uuid'])->first();
        if ($existing !== null) {
            if ($existing->user_id !== $session->user_id || $existing->session_exercise_id !== $se->id) {
                throw ValidationException::withMessages(['set_uuid' => 'set_uuid is already in use']);
            }
            if ($existing->client_at->gt($at)) { // nilai dengan `at` terbaru menang
                return ['skipped' => true];
            }
        }
        $data = [
            'session_exercise_id' => $se->id, 'user_id' => $session->user_id, 'set_no' => (int) $p['set_no'], 'kind' => $p['kind'],
            'weight_kg' => $p['weight_kg'] ?? null, 'reps' => $p['reps'] ?? null, 'reserve' => $p['reserve'] ?? null,
            'technique_flag' => (bool) ($p['technique_flag'] ?? false), 'discomfort' => $p['discomfort'] ?? 'none', 'client_at' => $at,
        ];
        $existing ? $existing->update($data) : SetLog::create(['uuid' => $p['set_uuid']] + $data);

        return [];
    }

    /** @param array<string, mixed> $p
     * @return array<string, mixed> */
    private function setDeleted(WorkoutSession $session, array $p): array
    {
        $deleted = SetLog::where('uuid', $p['set_uuid'])->where('user_id', $session->user_id)
            ->whereIn('session_exercise_id', $session->exercises()->select('id'))->delete();

        return $deleted ? [] : ['skipped' => true];
    }

    /** @param array<string, mixed> $p
     * @return array<string, mixed> */
    private function calibrationCompleted(WorkoutSession $session, array $p, CarbonImmutable $at): array
    {
        $se = $this->sessionExercise($session, $p);
        $weight = (float) Validator::make($p, ['working_weight_kg' => 'required|numeric|between:0,500'])->validate()['working_weight_kg'];
        $pe = $se->programExercise;
        $se->update(['calibrated_weight_kg' => $weight, 'target_weight_kg' => $weight, 'needs_calibration' => false,
            'target_reps' => array_fill(0, $se->sets_planned, $se->rep_min)]); // CAL-08
        $pe?->update(['working_weight_kg' => $weight, 'calibrated_at' => $at, 'target_reps' => array_fill(0, $se->sets_planned, $se->rep_min)]);

        return [];
    }

    /** @param array<string, mixed> $p
     * @return array<string, mixed> */
    private function exerciseSwapped(WorkoutSession $session, array $p): array
    {
        $old = $this->sessionExercise($session, $p);
        $pe = $old->programExercise ?? throw ValidationException::withMessages(['session_exercise_id' => 'Tidak ada program exercise']);
        $pe->setRelation('program', $session->program()->with('user')->firstOrFail());
        $new = $this->swap->handle($pe, (int) $p['new_exercise_id']);

        if (($p['reason'] ?? 'user') === 'uncomfortable') {
            $session->user->exercisePreferences()->firstOrCreate(['exercise_id' => $old->exercise_id], ['status' => 'uncomfortable']);
        }
        $copy = $old->replicate()->fill([
            'program_exercise_id' => $new->id, 'exercise_id' => $new->exercise_id, 'measure_type' => $new->measure_type,
            'target_weight_kg' => null, 'needs_calibration' => $new->measure_type === 'weight_reps', 'calibrated_weight_kg' => null,
            'target_reps' => $new->target_reps, 'status' => 'pending', 'skip_reason' => null, 'swapped_to_id' => null,
            'performed_weight_kg' => null, 'performed_reps' => null, 'is_pr' => false,
        ]);
        $copy->save();
        $old->update(['status' => 'swapped', 'swapped_to_id' => $copy->id]);

        return ['new_session_exercise' => array_merge($copy->toArray(), ['exercise' => ['id' => $copy->exercise_id, 'name' => Exercise::find($copy->exercise_id)?->displayName()]])];
    }

    /** @param array<string, mixed> $p
     * @return array<string, mixed> */
    private function exerciseSkipped(WorkoutSession $session, array $p): array
    {
        $this->sessionExercise($session, $p)->update(['status' => 'skipped', 'skip_reason' => $p['reason'] ?? 'user']);

        return [];
    }

    /** @param array<string, mixed> $p
     * @return array<string, mixed> */
    private function preferenceSet(WorkoutSession $session, array $p): array
    {
        $user = $session->user;
        $exerciseId = (int) $p['exercise_id'];
        $user->exercisePreferences()->updateOrCreate(['exercise_id' => $exerciseId], ['status' => $p['status']]);
        if ($p['status'] === 'avoid') { // ADJ-05: slot dipilih ulang untuk sesi berikutnya
            $this->reselectSlot($user, $session, $exerciseId);
        }

        return [];
    }

    private function reselectSlot(User $user, WorkoutSession $session, int $exerciseId): void
    {
        $pe = $session->program->exercises()->where('status', 'active')->where('exercise_id', $exerciseId)->first();
        if ($pe === null) {
            return;
        }
        $pe->setRelation('program', $session->program->setRelation('user', $user));
        $alt = $this->swap->alternatives($pe)->first();
        if ($alt !== null) {
            $this->swap->handle($pe, $alt->exercise_id);
        }
    }

    /** @param array<string, mixed> $p
     * @return array<string, mixed> */
    private function cardioLogged(WorkoutSession $session, array $p): array
    {
        $se = $session->exercises()->where('exercise_id', $p['exercise_id'] ?? 0)->where('measure_type', 'cardio')->first()
            ?? throw ValidationException::withMessages(['exercise_id' => 'Cardio is not part of this session']);
        $minutes = (int) Validator::make($p, ['minutes' => 'required|integer|between:0,300'])->validate()['minutes'];
        $se->update(['cardio_minutes' => $minutes, 'status' => 'done']);

        return [];
    }

    /** @param array<string, mixed> $p
     * @return array<string, mixed> */
    private function noteSet(WorkoutSession $session, array $p): array
    {
        $v = Validator::make($p, ['exercise_id' => 'required|integer|exists:exercises,id', 'note' => 'nullable|string|max:280'])->validate();
        $note = trim((string) ($v['note'] ?? ''));
        $q = $session->user->exerciseNotes();
        $note === '' ? $q->where('exercise_id', $v['exercise_id'])->delete() : $q->updateOrCreate(['exercise_id' => $v['exercise_id']], ['note' => $note]);

        return [];
    }

    /** @return array<string, mixed> */
    private function sessionCancelled(WorkoutSession $session): array
    {
        $this->cancel->handle($session);

        return [];
    }

    /** @param array<string, mixed> $p
     * @return array<string, mixed> */
    private function sessionFinished(WorkoutSession $session, array $p, CarbonImmutable $at): array
    {
        $finishedAt = isset($p['finished_at']) ? CarbonImmutable::parse($p['finished_at'])->setTimezone(config('app.timezone')) : $at;
        $done = $this->finish->handle($session, $finishedAt);
        $this->evaluate->handle($done);

        return ['session_status' => $done->status];
    }
}

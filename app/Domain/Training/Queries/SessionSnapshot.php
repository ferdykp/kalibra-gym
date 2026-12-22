<?php

declare(strict_types=1);

namespace App\Domain\Training\Queries;

use App\Domain\Program\Actions\SwapExercise;
use App\Domain\Program\Queries\WarmupPlan;
use App\Domain\Program\Queries\WeekSchedule;
use App\Models\Achievement;
use App\Models\Adjustment;
use App\Models\Exercise;
use App\Models\Program;
use App\Models\SessionExercise;
use App\Models\SlotCandidate;
use App\Models\WorkoutSession;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Snapshot JSON untuk klien Sesi Aktif (06 §5.1) dan ringkasan sesi (US-23). */
final class SessionSnapshot
{
    /** @var array<int, string> */
    private array $notes = [];

    public function __construct(private SwapExercise $swap, private WeekSchedule $schedule, private WarmupPlan $warmup, private FreeExerciseProfile $free) {}

    /** @return array<string, mixed> */
    public function toArray(WorkoutSession $s): array
    {
        $s->load(['exercises.exercise.images', 'exercises.exercise.muscles', 'exercises.exercise.guide', 'exercises.sets', 'exercises.programExercise']);
        $program = $s->program()->with('user')->firstOrFail();
        $this->notes = $program->user->exerciseNotes()->pluck('note', 'exercise_id')->all();

        return [
            'session' => [
                'uuid' => $s->uuid, 'status' => $s->status, 'type' => $s->session_type, 'phase' => $s->phase, 'sequence_no' => $s->sequence_no,
                'estimated_seconds' => $s->estimated_seconds, 'gap_policy' => $s->gap_policy, 'gap_days' => $s->gap_days,
                'started_at' => $s->started_at->toIso8601String(), 'finished_at' => $s->finished_at?->toIso8601String(),
                'counted' => $s->counted, 'evaluated' => $s->evaluated_at !== null,
                'warmup' => $this->warmup->for($program->user),
                'name' => $s->isFree() ? ($s->routine->name ?? __('program.routine_default')) : workout_name($s->session_type, $program->split),
                'free' => $s->isFree(),
                'deload' => (bool) $s->deload,
                'experienced' => in_array($program->user->profile?->experience, ['intermediate', 'advanced'], true),
            ],
            'exercises' => $s->exercises->map(fn (SessionExercise $e) => $this->exercise($e, $program))->values()->all(),
            'summary' => $s->evaluated_at !== null ? $this->summary($s) : null,
        ];
    }

    /** @return array<string, mixed> */
    private function exercise(SessionExercise $e, Program $program): array
    {
        $ex = $e->exercise;
        $pe = $e->programExercise;
        $cand = SlotCandidate::where('movement_slot_id', $e->movement_slot_id)->where('exercise_id', $e->exercise_id)->first();
        $load = $pe !== null ? ['load_type' => $pe->load_type, 'step_kg' => $pe->step_kg, 'min_kg' => $pe->min_kg, 'start_kg' => $cand?->start_kg !== null ? (float) $cand->start_kg : null]
            : array_intersect_key($this->free->for($ex), array_flip(['load_type', 'step_kg', 'min_kg', 'start_kg'])); // CUS-02
        $alts = [];
        if ($pe !== null && $e->measure_type !== 'cardio' && $e->status === 'pending') {
            $alts = $this->swap->alternatives($pe->setRelation('program', $program))->map(fn ($c) => [
                'id' => $c->exercise_id, 'name' => $c->exercise->displayName(), 'equipment' => $c->exercise->equipment_category,
                'image' => $c->exercise->images->first()?->url(),
            ])->values()->all();
        }

        return [
            'id' => $e->id, 'position' => $e->position, 'status' => $e->status, 'skip_reason' => $e->skip_reason,
            'exercise' => [
                'id' => $ex->id, 'name' => $ex->displayName(), 'slug' => $ex->slug, 'needs_supervision' => $ex->needs_supervision,
                'images' => $ex->images->map(fn ($i) => $i->url())->filter()->values()->all(),
                'muscles' => ['primary' => $ex->muscles->where('pivot.role', 'primary')->pluck('code')->values()->all(), 'secondary' => $ex->muscles->where('pivot.role', 'secondary')->pluck('code')->values()->all()],
                'guide' => $ex->guide ? ['purpose' => $ex->guide->purpose, 'steps' => $ex->guide->steps, 'feel' => $ex->guide->feel, 'mistakes' => $ex->guide->mistakes] : null,
            ],
            'measure_type' => $e->measure_type, ...$load,
            'sets_planned' => $e->sets_planned, 'rep_min' => $e->rep_min, 'rep_max' => $e->rep_max, 'target_weight_kg' => $e->target_weight_kg,
            'target_reps' => $e->target_reps, 'rest_seconds' => $e->rest_seconds, 'warmup_sets' => $e->warmup_sets,
            'needs_calibration' => $e->needs_calibration, 'calibrated_weight_kg' => $e->calibrated_weight_kg, 'cardio_minutes' => $e->cardio_minutes,
            'is_pr' => $e->is_pr, 'performed_weight_kg' => $e->performed_weight_kg, 'note' => $this->notes[$e->exercise_id] ?? null,
            'sets' => $e->sets->map(fn ($l) => [
                'uuid' => $l->uuid, 'set_no' => $l->set_no, 'kind' => $l->kind, 'weight_kg' => $l->weight_kg, 'reps' => $l->reps, 'reserve' => $l->reserve,
                'technique_flag' => $l->technique_flag, 'discomfort' => $l->discomfort,
            ])->values()->all(),
            'alternatives' => $alts,
        ];
    }

    /** @return array<string, mixed> */
    public function summary(WorkoutSession $s): array
    {
        $names = Exercise::whereIn('id', $s->exercises()->pluck('exercise_id'))->get()->keyBy('id');
        $messages = Adjustment::where('workout_session_id', $s->id)->orderBy('id')->get()
            ->map(function (Adjustment $a) use ($names) {
                $p = $a->message_params;
                $key = $a->reason_code === 'reps_up' && ($p['weight'] ?? null) === null ? 'reps_up_bodyweight' : $a->reason_code;
                $text = __("reasons.{$key}", [
                    'exercise' => ($names[$p['exercise_id'] ?? 0] ?? null)?->displayName() ?? '', 'weight' => $this->kg($p['weight'] ?? null),
                    'rep_min' => $p['rep_min'] ?? '', 'rep_max' => $p['rep_max'] ?? '',
                ]);

                return ['reason_code' => $a->reason_code, 'rule_id' => $a->rule_id, 'text' => $text, 'changed' => $a->before !== $a->after];
            })->filter(fn ($m) => $m['text'] !== '')->values()->all();

        $program = $s->program;

        return [
            'title' => $s->isFree() ? __('reasons.summary_free') : (__('reasons.summary_title')[$s->phase] ?? ''),
            'counted' => $s->counted, 'completed_sets' => $s->completed_working_sets, 'planned_sets' => $s->planned_working_sets,
            'duration_minutes' => $s->finished_at ? (int) round($s->started_at->diffInSeconds($s->finished_at) / 60) : null,
            'messages' => $messages,
            'prs' => $s->exercises()->where('is_pr', true)->get()->map(fn ($e) => ['name' => $names[$e->exercise_id]->displayName(), 'weight_kg' => $e->performed_weight_kg])->all(),
            'doms_tip' => $program->counted_sessions <= 2 ? __('reasons.doms_tip') : null,
            'phase_advanced' => $program->graduated_at === null ? null : ['graduated' => true],
            'next' => $this->next($program),
            'achievements' => Achievement::where('workout_session_id', $s->id)->pluck('code')
                ->map(fn (string $c) => ['code' => $c, 'title' => __("progress.achievements.{$c}.0"), 'desc' => __("progress.achievements.{$c}.1")])->values()->all(),
            'comparisons' => $this->comparisons($s, $names),
        ];
    }

    private function kg(?float $w): string
    {
        return $w === null ? '' : rtrim(rtrim(number_format($w, 2, ',', ''), '0'), ',');
    }

    /** @return array{name: string, focus: string, day: string} */
    private function next(Program $program): array
    {
        $type = $program->typeFor($program->next_sequence_no);
        $day = $this->schedule->nextDay($program->user, $program, CarbonImmutable::now()->addDay());

        return ['name' => workout_name($type, $program->split), 'focus' => workout_focus($type, $program->split), 'day' => __('program.weekdays')[$day->isoWeekday()].', '.$day->translatedFormat('j M')];
    }

    /**
     * Perbandingan dengan sesi sebelumnya untuk exercise yang sama.
     *
     * @param  Collection<int, Exercise>  $names
     * @return list<array{name: string, weight_delta: ?float, reps_delta: int, weight: ?float}>
     */
    private function comparisons(WorkoutSession $s, $names): array
    {
        $out = [];
        foreach ($s->exercises()->whereNotNull('performed_reps')->get() as $e) {
            $prev = SessionExercise::with('session')->where('user_id', $s->user_id)->where('exercise_id', $e->exercise_id)->whereNotNull('performed_reps')
                ->where('workout_session_id', '!=', $s->id)
                ->whereHas('session', fn ($q) => $q->where('started_at', '<', $s->started_at))
                ->get()->sortByDesc(fn (SessionExercise $x) => $x->session->started_at)->first();
            if ($prev === null) {
                continue;
            }
            $out[] = [
                'name' => isset($names[$e->exercise_id]) ? $names[$e->exercise_id]->displayName() : '',
                'weight' => $e->performed_weight_kg,
                'weight_delta' => $e->performed_weight_kg !== null && $prev->performed_weight_kg !== null ? round($e->performed_weight_kg - $prev->performed_weight_kg, 2) : null,
                'reps_delta' => array_sum($e->performed_reps ?? []) - array_sum($prev->performed_reps ?? []),
            ];
        }

        return $out;
    }
}

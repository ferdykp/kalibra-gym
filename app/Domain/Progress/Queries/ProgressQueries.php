<?php

declare(strict_types=1);

namespace App\Domain\Progress\Queries;

use App\Domain\Training\Rules\OneRepMax;
use App\Domain\Training\Rules\WeightRounder;
use App\Models\Program;
use App\Models\SessionExercise;
use App\Models\SetLog;
use App\Models\User;
use App\Models\WorkoutSession;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/** 07 §6: ExerciseProgress, WeeklyConsistency, PersonalRecords. Semua dibatasi ke pengguna. */
final class ProgressQueries
{
    /** @return EloquentCollection<int, SessionExercise> baris session_exercises yang sudah dievaluasi, terlama dulu */
    private function performed(User $user, ?int $exerciseId = null): EloquentCollection
    {
        return SessionExercise::query()
            ->where('session_exercises.user_id', $user->id)
            ->when($exerciseId, fn ($q) => $q->where('session_exercises.exercise_id', $exerciseId))
            ->whereNotNull('performed_reps')
            ->whereHas('session', fn ($q) => $q->whereIn('status', ['finished', 'auto_finished']))
            ->with(['session', 'exercise.images'])
            ->get()
            ->sortBy(fn (SessionExercise $e) => $e->session->started_at)
            ->values();
    }

    /**
     * Daftar exercise yang pernah dilakukan.
     *
     * @return list<array{exercise_id: int, name: string, slug: string, weighted: bool, images: list<string>, first: ?float, current: ?float, gain: ?float, last_reps: list<int>, sessions: int, is_pr: bool}>
     */
    public function exercises(User $user): array
    {
        return $this->performed($user)->groupBy('exercise_id')->map(function (Collection $rows) {
            $first = $rows->first();
            $last = $rows->last();
            $weighted = $first->measure_type === 'weight_reps';

            return [
                'exercise_id' => $first->exercise_id, 'name' => $first->exercise->displayName(), 'slug' => $first->exercise->slug, 'weighted' => $weighted,
                'images' => $first->exercise->images->take(2)->map(fn ($i) => $i->url())->values()->all(),
                'first' => $first->performed_weight_kg, 'current' => $last->performed_weight_kg,
                'gain' => $weighted && $first->performed_weight_kg !== null ? round(($last->performed_weight_kg ?? 0) - $first->performed_weight_kg, 2) : null,
                'last_reps' => $last->performed_reps ?? [], 'sessions' => $rows->count(), 'is_pr' => $rows->contains('is_pr', true),
            ];
        })->sortByDesc('sessions')->values()->all();
    }

    /**
     * Grafik beban (atau repetisi tertinggi) per sesi + set sesi terakhir + PR.
     *
     * @return array{name: string, weighted: bool, uuids: list<string>, labels: list<string>, values: list<float|int|null>, pr: ?float, last_sets: list<array{set_no: int, weight: ?float, reps: ?int, reserve: ?string}>, last_date: ?string, summary_key: string, summary: array<string, mixed>}|null
     */
    public function exerciseDetail(User $user, int $exerciseId, ?int $weeks = null): ?array
    {
        $rows = $this->performed($user, $exerciseId);
        if ($weeks !== null) {
            $from = now()->subWeeks($weeks);
            $rows = $rows->filter(fn (SessionExercise $r) => $r->session->started_at->gte($from))->values();
        }
        if ($rows->isEmpty()) {
            return null;
        }
        $weighted = $rows->first()->measure_type === 'weight_reps';
        $tz = $user->profile->timezone ?? 'Asia/Jakarta';
        $last = $rows->last();
        $first = $rows->first();
        $pr = $rows->max('performed_weight_kg');

        $summaryKey = 'steady';
        $params = [];
        if ($weighted && $first->performed_weight_kg !== null && $last->performed_weight_kg > $first->performed_weight_kg) {
            $summaryKey = 'gained';
            $params = ['from' => $first->performed_weight_kg, 'to' => $last->performed_weight_kg, 'gain' => round($last->performed_weight_kg - $first->performed_weight_kg, 2), 'n' => $rows->count()];
        } elseif (! $weighted && count($rows) > 1 && max($last->performed_reps ?? [0]) > max($first->performed_reps ?? [0])) {
            $summaryKey = 'reps_gained';
            $params = ['from' => max($first->performed_reps), 'to' => max($last->performed_reps)];
        } elseif ($weighted) {
            $params = ['to' => $last->performed_weight_kg];
        } else { // tanpa beban dan repetisi belum naik: jangan tampilkan kalimat "kg"
            $summaryKey = 'steady_reps';
            $params = ['to' => max($last->performed_reps ?: [0])];
        }

        return [
            'name' => $last->exercise->displayName(), 'weighted' => $weighted,
            'uuids' => $rows->map(fn ($r) => $r->session->uuid)->all(),
            'labels' => $rows->map(fn ($r) => CarbonImmutable::instance($r->session->started_at)->setTimezone($tz)->translatedFormat('d M'))->all(),
            'values' => $rows->map(fn ($r) => $weighted ? $r->performed_weight_kg : max($r->performed_reps ?? [0]))->all(),
            'pr' => $pr,
            'last_sets' => $last->sets()->where('kind', 'working')->orderBy('set_no')->get()->map(fn ($s) => ['set_no' => $s->set_no, 'weight' => $s->weight_kg, 'reps' => $s->reps, 'reserve' => $s->reserve])->all(),
            'last_date' => CarbonImmutable::instance($last->session->started_at)->setTimezone($tz)->translatedFormat('d M Y'),
            'summary_key' => $summaryKey, 'summary' => $params,
        ];
    }

    /**
     * Batang konsistensi: rencana vs dihitung per minggu kalender (Senin–Minggu, zona waktu pengguna), maksimal 12 minggu.
     *
     * @return list<array{label: string, planned: int, counted: int, current: bool}>
     */
    public function weeklyConsistency(User $user, Program $program, int $weeks = 12): array
    {
        $tz = $user->profile->timezone ?? 'Asia/Jakarta';
        $now = CarbonImmutable::now($tz);
        $firstWeek = CarbonImmutable::instance($program->started_at)->setTimezone($tz)->startOfWeek();
        $start = $firstWeek;
        while ($start->addWeeks($weeks)->lte($now->startOfWeek())) {
            $start = $start->addWeek();
        }
        $dbTz = config('app.timezone');
        $out = [];
        for ($w = $start; $w->lte($now->startOfWeek()); $w = $w->addWeek()) {
            $counted = WorkoutSession::where('user_id', $user->id)->where('program_id', $program->id)->where('counted', true)
                ->whereBetween('started_at', [$w->setTimezone($dbTz), $w->addWeek()->setTimezone($dbTz)])->count();
            $out[] = ['label' => $w->translatedFormat('d M'), 'planned' => $program->days_per_week, 'counted' => $counted, 'current' => $w->eq($now->startOfWeek())];
        }

        return $out;
    }

    /** @return list<array{name: string, weight: float, date: string, e1rm: ?float}> PR tertinggi per exercise + estimasi 1RM terbaik (PRG-10) */
    public function personalRecords(User $user): array
    {
        $tz = $user->profile->timezone ?? 'Asia/Jakarta';
        $maxReps = (int) config('training.progress.e1rm_max_reps');
        $rows = $this->performed($user)->where('measure_type', 'weight_reps')->whereNotNull('performed_weight_kg')->values();
        $rows->load(['sets' => fn ($q) => $q->where('kind', 'working')->whereNotNull('weight_kg')->where('reps', '>', 0)]);

        return $rows->groupBy('exercise_id')
            ->map(function (Collection $rows) use ($tz, $maxReps) {
                $best = $rows->sortByDesc('performed_weight_kg')->first();
                $e1rm = $rows->flatMap->sets->where('reps', '<=', $maxReps)->map(fn ($s) => self::epley((float) $s->weight_kg, (int) $s->reps))->max();

                return ['name' => $best->exercise->displayName(), 'weight' => (float) $best->performed_weight_kg, 'date' => CarbonImmutable::instance($best->session->started_at)->setTimezone($tz)->translatedFormat('d M Y'), 'e1rm' => $e1rm];
            })->sortByDesc('weight')->values()->all();
    }

    /** PRG-10: estimasi 1RM Epley, dibulatkan 0,5 kg untuk tampilan. */
    public static function epley(float $weight, int $reps): float
    {
        return round((new OneRepMax(new WeightRounder))->epley($weight, $reps) * 2) / 2;
    }

    /**
     * Kalender latihan satu bulan (zona waktu pengguna): tanggal → jenis hari.
     *
     * @return array{month: CarbonImmutable, days: array<string, string>}
     */
    public function calendar(User $user, ?string $month = null): array
    {
        $tz = $user->profile->timezone ?? 'Asia/Jakarta';
        $start = ($month !== null && preg_match('/^\d{4}-\d{2}$/', $month) ? CarbonImmutable::createFromFormat('!Y-m', $month, $tz) : CarbonImmutable::now($tz))->startOfMonth();
        $dbTz = config('app.timezone');
        $days = [];
        WorkoutSession::where('user_id', $user->id)->whereIn('status', ['finished', 'auto_finished'])
            ->whereBetween('started_at', [$start->setTimezone($dbTz), $start->addMonth()->setTimezone($dbTz)])
            ->get(['started_at', 'counted', 'kind', 'deload'])
            ->each(function (WorkoutSession $s) use (&$days, $tz) {
                $d = CarbonImmutable::instance($s->started_at)->setTimezone($tz)->format('Y-m-d');
                $type = $s->kind === 'free' ? 'free' : ($s->deload ? 'deload' : ($s->counted ? 'counted' : 'partial'));
                // satu hari bisa punya beberapa sesi: program dihitung > deload > bebas > sebagian
                $rank = ['counted' => 4, 'deload' => 3, 'free' => 2, 'partial' => 1];
                if (! isset($days[$d]) || $rank[$type] > $rank[$days[$d]]) {
                    $days[$d] = $type;
                }
            });

        return ['month' => $start, 'days' => $days];
    }

    /** @return list<array{date: string, label: string, weight: float}> riwayat berat badan, terlama dulu */
    public function bodyWeights(User $user, int $limit = 90): array
    {
        return $user->bodyWeights()->latest('measured_on')->limit($limit)->get()->reverse()
            ->map(fn ($w) => ['date' => $w->measured_on->toDateString(), 'label' => $w->measured_on->translatedFormat('d M'), 'weight' => $w->weight_kg])->values()->all();
    }

    /** @return Collection<int, WorkoutSession> */
    public function history(User $user, int $limit = 50): Collection
    {
        return WorkoutSession::where('user_id', $user->id)->whereIn('status', ['finished', 'auto_finished'])->with(['program:id,split', 'routine:id,name'])->latest('started_at')->limit($limit)->get();
    }

    /**
     * Volume mingguan (Σ beban × repetisi set kerja berbeban), 12 minggu terakhir, zona waktu pengguna.
     *
     * @return list<array{label: string, volume: int}>
     */
    public function weeklyVolume(User $user, int $weeks = 12): array
    {
        $tz = $user->profile->timezone ?? 'Asia/Jakarta';
        $monday = CarbonImmutable::now($tz)->startOfWeek();
        $start = $monday->subWeeks($weeks - 1);
        $sets = SetLog::where('user_id', $user->id)->where('kind', 'working')->whereNotNull('weight_kg')->whereNotNull('reps')
            ->whereHas('sessionExercise.session', fn ($q) => $q->whereIn('status', ['finished', 'auto_finished'])->where('started_at', '>=', $start->setTimezone(config('app.timezone'))))
            ->with('sessionExercise.session:id,started_at')->get();
        $by = $sets->groupBy(fn ($s) => CarbonImmutable::instance($s->sessionExercise->session->started_at)->setTimezone($tz)->startOfWeek()->format('Y-m-d'));
        $out = [];
        for ($w = $start; $w->lte($monday); $w = $w->addWeek()) {
            $out[] = ['label' => $w->translatedFormat('d M'), 'volume' => (int) round(($by[$w->format('Y-m-d')] ?? collect())->sum(fn ($s) => $s->weight_kg * $s->reps))];
        }

        return $out;
    }
}

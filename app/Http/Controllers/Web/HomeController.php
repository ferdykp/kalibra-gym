<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Program\Queries\ProgramOverview;
use App\Domain\Program\Queries\WarmupPlan;
use App\Domain\Program\Queries\WeekSchedule;
use App\Domain\Training\Rules\DeloadPolicy;
use App\Domain\Training\Rules\NutritionGuide;
use App\Domain\Training\Rules\SessionSequencer;
use App\Http\Controllers\Controller;
use App\Models\Adjustment;
use App\Models\Exercise;
use App\Models\Offer;
use App\Models\Program;
use App\Models\SessionExercise;
use App\Models\User;
use App\Models\WorkoutSession;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class HomeController extends Controller
{
    /**
     * Rekap minggu lalu (Senin–Minggu): sesi dihitung, kenaikan beban, rekor. Null bila program belum berjalan seminggu penuh.
     *
     * @return array{sessions: int, planned: int, ups: list<array{exercise: string, weight: string}>, prs: int}|null
     */
    private function recap(User $user, Program $program): ?array
    {
        $tz = $user->profile->timezone ?? 'Asia/Jakarta';
        $db = config('app.timezone');
        $start = CarbonImmutable::now($tz)->startOfWeek()->subWeek();
        $end = $start->addWeek();
        if (CarbonImmutable::instance($program->started_at)->setTimezone($tz)->gte($end)) {
            return null;
        }
        $range = [$start->setTimezone($db), $end->setTimezone($db)];
        $sessionIds = WorkoutSession::where('user_id', $user->id)->where('program_id', $program->id)->whereBetween('started_at', $range)->pluck('id');
        $names = Exercise::pluck('name_id', 'id');
        $ups = Adjustment::whereIn('workout_session_id', $sessionIds)->where('reason_code', 'weight_up')->latest('id')->get()
            ->unique(fn ($a) => $a->message_params['exercise_id'] ?? 0)->take(2)
            ->map(fn ($a) => ['exercise' => (string) ($names[$a->message_params['exercise_id'] ?? 0] ?? ''), 'weight' => rtrim(rtrim(number_format((float) ($a->after['weight'] ?? 0), 2, ',', ''), '0'), ',')])->values()->all();

        return [
            'sessions' => WorkoutSession::whereIn('id', $sessionIds)->where('counted', true)->count(),
            'planned' => $program->days_per_week,
            'ups' => $ups,
            'prs' => SessionExercise::whereIn('workout_session_id', $sessionIds)->where('is_pr', true)->count(),
        ];
    }

    /** US-07: sesi yang dihitung minggu ini (Senin–Minggu, zona waktu pengguna). */
    private function doneThisWeek(User $user, Program $program): int
    {
        $tz = $user->profile->timezone ?? 'Asia/Jakarta';
        $start = CarbonImmutable::now($tz)->startOfWeek();
        $db = config('app.timezone');

        return WorkoutSession::where('user_id', $user->id)->where('program_id', $program->id)->where('counted', true)
            ->whereBetween('started_at', [$start->setTimezone($db), $start->addWeek()->setTimezone($db)])->count();
    }

    /** @return array{protein_g: int, water_l: float, kcal: ?int}|null */
    private function nutrition(User $user, Program $program, NutritionGuide $guide): ?array
    {
        $p = $user->profile;

        return $guide->for($p->weight_kg !== null ? (float) $p->weight_kg : null, $program->goal, $program->days_per_week, $p->height_cm, $p->birth_year ? (int) date('Y') - (int) $p->birth_year : null, $p->sex);
    }

    /** @return list<array<string, mixed>> */
    private function offers(User $user): array
    {
        $names = fn (array $ids) => Exercise::whereIn('id', $ids)->get()->keyBy('id');
        $out = [];
        foreach (Offer::where('user_id', $user->id)->where('status', 'open')->with('programExercise.exercise')->latest()->get() as $o) {
            $p = $o->payload;
            $alts = collect($names($p['alternatives'] ?? []))->map(fn ($e) => ['id' => $e->id, 'name' => $e->displayName()])->values()->all();
            $key = $o->type === 'frequency_down' && isset($p['shorter_duration']) ? 'duration_down' : $o->type;
            $text = match ($o->type) {
                'phase_upgrade' => __('program.offers.phase_upgrade', ['new' => $names([$p['to']])[$p['to']]->displayName(), 'old' => $names([$p['from']])[$p['from']]->displayName()]),
                default => __('program.offers.'.$key, ['exercise' => $o->programExercise?->exercise->displayName() ?? '']),
            };
            $out[] = ['id' => $o->id, 'type' => $o->type, 'text' => $text, 'alternatives' => $alts, 'exposures' => $p['exposures'] ?? null];
        }

        return $out;
    }

    public function __invoke(Request $request, ProgramOverview $overview, SessionSequencer $sequencer, WeekSchedule $schedule, WarmupPlan $warmup, DeloadPolicy $deload, NutritionGuide $nutrition): View|RedirectResponse
    {
        $program = $request->user()->activeProgram;
        if ($program?->graduated_at !== null && $program->graduation_seen_at === null) {
            return redirect()->route('program.graduate'); // STR-07: layar kelulusan sekali
        }
        $data = ['user' => $request->user(), 'program' => $program];

        if ($program !== null) {
            $data['openSession'] = WorkoutSession::where('user_id', $request->user()->id)->where('status', 'in_progress')->first();
            $type = $sequencer->typeFor($program->next_sequence_no, count($program->sessionTypes()));
            $data['offers'] = $this->offers($request->user());
            $data += [
                'type' => $type,
                'warmup' => $warmup->for($request->user()),
                'nutrition' => $this->nutrition($request->user(), $program, $nutrition),
                'deload' => $deload->isDeload($program->counted_sessions, $program->days_per_week, $program->deload_every),
                'preview' => $overview->exercises($program, $type),
                'count' => $overview->exercises($program, $type)->count() + ($overview->cardio($program) ? 1 : 0),
                'minutes' => (int) round($overview->estimateSeconds($program, $type) / 60),
                'journey' => $overview->journey($program),
                'week' => ['planned' => $program->days_per_week, 'done' => $this->doneThisWeek($request->user(), $program)],
                'schedule' => $schedule->build($request->user(), $program),
                'ahead' => collect($schedule->upcoming($request->user(), $program, 4))->mapWithKeys(fn ($u) => [$u['date']->toDateString() => $u['type']])->all(),
                'recap' => $this->recap($request->user(), $program),
                'routines' => $request->user()->routines()->withCount('exercises')->latest('updated_at')->limit(3)->get(),
            ];
        }

        return view('home', $data);
    }
}

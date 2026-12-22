<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Program\Actions\ApplyKnownWeights;
use App\Domain\Program\Actions\RestartProgram;
use App\Domain\Program\Actions\SwapExercise;
use App\Domain\Program\InsufficientEquipment;
use App\Domain\Program\Queries\ProgramOverview;
use App\Domain\Program\Queries\WarmupPlan;
use App\Domain\Program\Queries\WeekSchedule;
use App\Domain\Training\Rules\ExperiencePlan;
use App\Http\Controllers\Controller;
use App\Models\Adjustment;
use App\Models\Exercise;
use App\Models\Program;
use App\Models\ProgramExercise;
use App\Models\SessionExercise;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class ProgramController extends Controller
{
    public function summary(Request $request, ProgramOverview $overview, WeekSchedule $schedule): View|RedirectResponse
    {
        $program = $request->user()->activeProgram;
        if ($program === null) {
            return redirect()->route('dashboard');
        }
        $profile = $request->user()->profile;

        $experienced = in_array($profile->experience ?? 'none', ['intermediate', 'advanced'], true);

        return view('program.summary', [
            'program' => $program,
            // KNW-01: menengah/mahir boleh mengisi beban yang sudah diketahui untuk exercise yang belum punya beban kerja
            'unknown' => $experienced ? $program->exercises()->where('status', 'active')->where('measure_type', 'weight_reps')->whereNull('working_weight_kg')->with(['exercise', 'slot'])->get()->sortBy(fn ($pe) => [$pe->slot->session_type, $pe->slot->position])->values() : collect(), 'byType' => collect($program->sessionTypes())->mapWithKeys(fn (string $t) => [$t => $overview->exercises($program, $t)])->all(),
            'capped' => $profile->requested_days_per_week > $profile->days_per_week ? $profile->requested_days_per_week : null,
            'firstDay' => $schedule->nextDay($request->user(), $program),
        ]);
    }

    public function index(Request $request, ProgramOverview $overview, SwapExercise $swap, WeekSchedule $schedule, WarmupPlan $warmup): View|RedirectResponse
    {
        $program = $request->user()->activeProgram;
        if ($program === null) {
            return redirect()->route('dashboard');
        }
        $sessions = [];
        foreach ($program->sessionTypes() as $type) {
            $sessions[$type] = $overview->exercises($program, $type)->map(fn (ProgramExercise $e) => [
                'model' => $e,
                'alternatives' => $swap->alternatives($e->setRelation('program', $program))->map(fn ($c) => [
                    'id' => $c->exercise_id, 'name' => $c->exercise->displayName(), 'equipment' => $c->exercise->equipment_category,
                    'level' => __('library.levels')[$c->difficulty] ?? '', 'image' => $c->exercise->images->first()?->url(),
                ])->values()->all(),
            ]);
        }

        $upcoming = $schedule->upcoming($request->user(), $program);
        $minutes = collect($program->sessionTypes())->mapWithKeys(fn (string $t) => [$t => (int) round($overview->estimateSeconds($program, $t) / 60)])->all();

        return view('program.index', ['warmup' => $warmup->for($request->user()), 'upcoming' => $upcoming, 'nextType' => $program->typeFor($program->next_sequence_no), 'minutes' => $minutes, 'notes' => $request->user()->exerciseNotes()->pluck('note', 'exercise_id')->all(), 'program' => $program, 'sessions' => $sessions, 'cardio' => $overview->cardio($program), 'journey' => $overview->journey($program), 'histories' => $this->histories($program)]);
    }

    public function swap(Request $request, ProgramExercise $programExercise, SwapExercise $action): RedirectResponse
    {
        Gate::authorize('update', $programExercise);
        $data = $request->validate(['exercise_id' => 'required|integer']);
        $programExercise->setRelation('program', $programExercise->program()->with('user')->first());
        $action->handle($programExercise, (int) $data['exercise_id']);

        return redirect()->route('program')->with('status', __('program.swap_done'));
    }

    public function step(Request $request, ProgramExercise $programExercise): RedirectResponse
    {
        Gate::authorize('update', $programExercise);
        abort_unless($programExercise->measure_type === 'weight_reps', 422);
        $data = $request->validate(['step_kg' => 'required|numeric|min:0.5|max:25']);
        $programExercise->update(['step_kg' => $data['step_kg']]);

        return redirect()->route('program')->with('status', __('program.step_saved'));
    }

    /** @return array<int, list<array{at: string, text: string}>> program_exercise_id → perubahan, terbaru di atas (US-12) */
    private function histories(Program $program): array
    {
        $names = Exercise::pluck('name_id', 'id');
        $out = [];
        foreach (Adjustment::where('program_id', $program->id)->whereNotNull('program_exercise_id')->latest('id')->limit(200)->get() as $a) {
            if ($a->before === $a->after) {
                continue;
            }
            $p = $a->message_params;
            $kg = fn ($w) => $w === null ? '' : rtrim(rtrim(number_format((float) $w, 2, ',', ''), '0'), ',');
            $text = __("reasons.{$a->reason_code}", ['exercise' => $names[$p['exercise_id'] ?? 0] ?? '', 'weight' => $kg($p['weight'] ?? $a->after['weight'] ?? null), 'rep_min' => $p['rep_min'] ?? '', 'rep_max' => $p['rep_max'] ?? '']);
            if ($text === "reasons.{$a->reason_code}" || $text === '') {
                $text = __('program.history_reps', ['from' => implode(',', $a->before['target_reps'] ?? []), 'to' => implode(',', $a->after['target_reps'] ?? [])]);
            }
            $out[$a->program_exercise_id][] = ['at' => $a->created_at?->translatedFormat('d M Y') ?? '', 'text' => $text.' ('.__('program.history_weight', ['from' => $kg($a->before['weight'] ?? null), 'to' => $kg($a->after['weight'] ?? null)]).')'];
        }

        return $out;
    }

    /** STR-07 / US-31: layar kelulusan, tampil sekali. */
    public function graduate(Request $request): View|RedirectResponse
    {
        $program = $request->user()->activeProgram;
        if ($program?->graduated_at === null) {
            return redirect()->route('dashboard');
        }

        return view('program.graduate', [
            'program' => $program,
            'prs' => SessionExercise::where('user_id', $request->user()->id)->where('is_pr', true)->count(),
        ]);
    }

    public function graduateSeen(Request $request): RedirectResponse
    {
        $request->user()->activeProgram?->update(['graduation_seen_at' => now()]);

        return redirect()->route('dashboard');
    }

    /** KNW-01: simpan beban yang sudah diketahui (beban × repetisi) dari layar ringkasan program. */
    public function knownWeights(Request $request, ApplyKnownWeights $apply): RedirectResponse
    {
        $data = $request->validate([
            'known' => ['required', 'array'], 'known.*.weight' => ['nullable', 'numeric', 'between:0.5,500'], 'known.*.reps' => ['nullable', 'integer', 'between:1,30'],
        ]);
        $program = $request->user()->activeProgram ?? abort(404);
        $n = $apply->handle($program, $data['known']); // hanya exercise program aktif pengguna ini yang diproses

        return redirect()->route('program.summary')->with('status', trans_choice('program.known.saved', $n, ['n' => $n]));
    }

    /** CYC-02: setelah lulus, pemula bisa naik ke level menengah (program baru, beban dibawa lewat CYC-03). */
    public function levelUp(Request $request, RestartProgram $restart, ExperiencePlan $plan): RedirectResponse
    {
        $user = $request->user();
        $program = $user->activeProgram;
        $profile = $user->profile;
        abort_if($program?->graduated_at === null || ! in_array($profile->experience ?? 'none', ['none', 'novice'], true), 403);
        $program->update(['graduation_seen_at' => now()]);
        $profile->update(['experience' => 'intermediate', 'split_preference' => null, 'days_per_week' => $plan->days('intermediate', (int) ($profile->requested_days_per_week ?? $profile->days_per_week))]);
        try {
            $restart->handle($user);
        } catch (InsufficientEquipment) {
            return redirect()->route('profile.edit')->with('status', __('profile.restart_failed'));
        }

        return redirect()->route('program.summary');
    }

    /** Momen naik fase (PHS-02) sudah dibaca. */
    public function phaseSeen(Request $request): RedirectResponse
    {
        $program = $request->user()->activeProgram;
        $program?->update(['phase_announced' => $program->current_phase]);

        return redirect()->route('dashboard');
    }

    /** Catatan pribadi exercise (mis. setelan kursi). Kosong = hapus. */
    public function note(Request $request, ProgramExercise $programExercise): RedirectResponse
    {
        Gate::authorize('update', $programExercise);
        $note = trim((string) $request->validate(['note' => 'nullable|string|max:280'])['note']);
        $q = $request->user()->exerciseNotes();
        $note === '' ? $q->where('exercise_id', $programExercise->exercise_id)->delete() : $q->updateOrCreate(['exercise_id' => $programExercise->exercise_id], ['note' => $note]);

        return redirect()->route('program')->with('status', __('program.note_saved'));
    }
}

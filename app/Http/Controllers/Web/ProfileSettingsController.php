<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Profile\Actions\ExportUserData;
use App\Domain\Program\Actions\ReconcileProgram;
use App\Domain\Program\Actions\RestartProgram;
use App\Domain\Program\Actions\SwapExercise;
use App\Domain\Program\Actions\UpdateSchedule;
use App\Domain\Program\InsufficientEquipment;
use App\Domain\Program\Queries\CandidateCatalog;
use App\Domain\Training\Rules\ExperiencePlan;
use App\Domain\Training\Rules\FocusPolicy;
use App\Http\Controllers\Controller;
use App\Models\Adjustment;
use App\Models\Equipment;
use App\Models\Program;
use App\Models\ProgramExercise;
use App\Models\SlotCandidate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** US-13, US-30: pengaturan di Profil; perubahan berlaku mulai sesi berikutnya. */
final class ProfileSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $avoid = SlotCandidate::with(['exercise', 'slot'])->get()->filter(fn ($c) => $c->slot->code !== 'CARDIO')
            ->map(fn ($c) => ['id' => $c->exercise_id, 'name' => $c->exercise->displayName()])->unique('id')->values();

        return view('profile.edit', [
            'user' => $user, 'profile' => $user->profile, 'program' => $user->activeProgram,
            'equipment' => Equipment::orderBy('sort')->get()->groupBy('group'),
            'ownedIds' => $user->equipment()->pluck('equipment.id')->all(),
            'avoidIds' => $user->exercisePreferences()->where('status', 'avoid')->pluck('exercise_id')->all(),
            'avoidOptions' => $avoid,
        ]);
    }

    public function goal(Request $request, ReconcileProgram $reconcile): RedirectResponse
    {
        $data = $request->validate(['goal' => ['required', Rule::in(['fat_loss', 'muscle', 'strength', 'recomposition', 'general', 'endurance'])]]);
        $user = $request->user();
        $user->profile()->update($data);
        $program = $user->activeProgram;
        if ($program !== null && $program->goal !== $data['goal']) {
            DB::transaction(function () use ($program, $data, $reconcile, $user) {
                $before = $program->goal;
                $program->update($data);
                $reconcile->handle($program->setRelation('user', $user)); // cardio & rentang ikut tujuan baru (3.7)
                Adjustment::create([
                    'user_id' => $user->id, 'program_id' => $program->id, 'rule_id' => 'GOAL', 'reason_code' => 'goal_changed',
                    'before' => ['goal' => $before], 'after' => ['goal' => $data['goal']], 'message_params' => [], 'created_at' => now(),
                ]);
            });
        }

        return $this->done();
    }

    /** FOC-03: ganti area fokus → program diselaraskan (set ekstra) mulai sesi berikutnya. */
    public function focus(Request $request, ReconcileProgram $reconcile, FocusPolicy $policy): RedirectResponse
    {
        $data = $request->validate([
            'focus' => ['nullable', 'array', 'max:'.config('training.focus.max_regions')], 'focus.*' => ['string', Rule::in(array_keys(config('training.focus.regions')))],
        ]);
        $user = $request->user();
        $focus = $policy->sanitize($data['focus'] ?? []);
        $profile = $user->profile()->firstOrFail();
        $before = (array) ($profile->focus_areas ?? []);
        $profile->update(['focus_areas' => $focus ?: null]);
        $program = $user->activeProgram;
        if ($program !== null && $before !== $focus) {
            DB::transaction(function () use ($program, $reconcile, $user, $before, $focus) {
                $reconcile->handle($program->setRelation('user', $user->fresh()));
                Adjustment::create([
                    'user_id' => $user->id, 'program_id' => $program->id, 'rule_id' => 'FOC-03', 'reason_code' => 'focus_changed',
                    'before' => ['focus' => $before], 'after' => ['focus' => $focus], 'message_params' => [], 'created_at' => now(),
                ]);
            });
        }

        return $this->done();
    }

    public function schedule(Request $request, UpdateSchedule $action, ExperiencePlan $plan): RedirectResponse
    {
        $level = (string) ($request->user()->profile->experience ?? 'none');
        $data = $request->validate([
            'training_days' => ['required', 'array', 'min:2', 'max:'.max($plan->allowedDays($level))], 'training_days.*' => ['integer', 'between:1,7', 'distinct'],
            'minutes' => ['required', Rule::in([30, 45, 60, 75, 90])],
        ]);
        $days = array_values(array_map('intval', $data['training_days']));
        sort($days);
        $user = $request->user();
        $program = $user->activeProgram;
        if ($program && $plan->split($level, count($days), $user->profile->split_preference) !== $program->split) {
            return back()->with('status', __('profile.split_change'));
        }
        $program ? $action->handle($program, count($days), (int) $data['minutes']) : $user->profile()->update(['days_per_week' => count($days), 'session_minutes' => $data['minutes']]);
        $user->profile()->update(['training_days' => $days]);

        return $this->done();
    }

    public function equipment(Request $request, ReconcileProgram $reconcile, CandidateCatalog $catalog): RedirectResponse
    {
        $data = $request->validate(['equipment' => 'required|array|min:1', 'equipment.*' => 'integer|exists:equipment,id']);
        $user = $request->user();
        $user->equipment()->sync($data['equipment']);
        $program = $user->activeProgram;
        if ($program === null) {
            return $this->done();
        }
        $reconcile->handle($program->setRelation('user', $user)); // slot yang tadinya kosong bisa terisi

        // Exercise yang alatnya sudah tidak ada: ditawarkan untuk diganti, tidak diganti diam-diam (P-06).
        $affected = $this->affected($program, $catalog, $user->equipment()->pluck('code')->all());

        return $this->done()->with('equipment_affected', $affected);
    }

    public function applyEquipment(Request $request, SwapExercise $swap, CandidateCatalog $catalog): RedirectResponse
    {
        $user = $request->user();
        $program = $user->activeProgram;
        abort_if($program === null, 404);
        $swapped = 0;
        foreach ($this->affected($program, $catalog, $user->equipment()->pluck('code')->all()) as $row) {
            $pe = ProgramExercise::with('program.user')->find($row['id']);
            $alt = $pe ? $swap->alternatives($pe)->first() : null;
            if ($alt !== null) {
                $swap->handle($pe, $alt->exercise_id);
                $swapped++;
            }
        }

        return redirect()->route('profile.edit')->with('status', __('profile.equipment_swapped', ['n' => $swapped]));
    }

    /**
     * @param  list<string>  $owned
     * @return list<array{id: int, name: string}>
     */
    private function affected(Program $program, CandidateCatalog $catalog, array $owned): array
    {
        return $program->exercises()->where('status', 'active')->with('exercise')->get()
            ->reject(fn (ProgramExercise $pe) => $catalog->requirementsMet($pe->exercise_id, $owned))
            ->map(fn (ProgramExercise $pe) => ['id' => $pe->id, 'name' => $pe->exercise->displayName()])->values()->all();
    }

    public function avoid(Request $request): RedirectResponse
    {
        $data = $request->validate(['avoid' => 'nullable|array', 'avoid.*' => 'integer|exists:exercises,id']);
        $user = $request->user();
        $user->exercisePreferences()->where('status', 'avoid')->delete();
        foreach (array_unique($data['avoid'] ?? []) as $id) {
            $user->exercisePreferences()->updateOrCreate(['exercise_id' => $id], ['status' => 'avoid']);
        }

        return $this->done();
    }

    public function body(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'birth_year' => ['nullable', 'integer', 'between:1930,'.date('Y')], 'height_cm' => ['nullable', 'integer', 'between:100,250'],
            'weight_kg' => ['nullable', 'numeric', 'between:25,300'], 'timezone' => ['required', Rule::in(array_keys(__('profile.tz')))],
            'sex' => ['nullable', Rule::in(['male', 'female'])],
        ]);
        $request->user()->profile()->update($data + ['sex' => null]);

        return $this->done();
    }

    private function done(): RedirectResponse
    {
        return redirect()->route('profile.edit')->with('status', __('profile.saved').' '.__('profile.applies_next'));
    }

    /** Unduh semua data saya (JSON). */
    public function export(Request $request, ExportUserData $export): Response
    {
        $json = json_encode($export->handle($request->user()), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return response((string) $json, 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="kalibra-data-'.now()->format('Y-m-d').'.json"',
        ]);
    }

    /** Ulang program dari awal (konfirmasi password). */
    public function restart(Request $request, RestartProgram $restart, ExperiencePlan $plan): RedirectResponse
    {
        $data = $request->validateWithBag('restart', [
            'password' => ['required', 'current_password'], 'experience' => ['nullable', Rule::in(ExperiencePlan::LEVELS)],
            'split' => ['nullable', Rule::in(['full_body', 'upper_lower', 'ppl'])],
        ]);
        $profile = $request->user()->profile;
        if (isset($data['experience'])) {
            $profile->update(['experience' => $data['experience'], 'days_per_week' => $plan->days($data['experience'], (int) $profile->requested_days_per_week)]);
        }
        $profile->update(['split_preference' => $data['split'] ?? null]); // SPL-01: tidak sah untuk level/hari → default dipakai
        try {
            $restart->handle($request->user());
        } catch (InsufficientEquipment) {
            return redirect()->route('profile.edit')->with('status', __('profile.restart_failed'));
        }

        return redirect()->route('program.summary');
    }
}

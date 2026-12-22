<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Program\Actions\UpdateSchedule;
use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\SlotCandidate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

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

    public function goal(Request $request): RedirectResponse
    {
        $data = $request->validate(['goal' => ['required', Rule::in(['fat_loss', 'muscle', 'strength', 'recomposition', 'general', 'endurance'])]]);
        $request->user()->profile()->update($data);
        $request->user()->activeProgram?->update($data);

        return $this->done();
    }

    public function schedule(Request $request, UpdateSchedule $action): RedirectResponse
    {
        $data = $request->validate(['days' => ['required', Rule::in([2, 3])], 'minutes' => ['required', Rule::in([30, 45, 60, 75, 90])]]);
        $program = $request->user()->activeProgram;
        $program ? $action->handle($program, (int) $data['days'], (int) $data['minutes']) : $request->user()->profile()->update(['days_per_week' => $data['days'], 'session_minutes' => $data['minutes']]);

        return $this->done();
    }

    public function equipment(Request $request): RedirectResponse
    {
        $data = $request->validate(['equipment' => 'required|array|min:1', 'equipment.*' => 'integer|exists:equipment,id']);
        $request->user()->equipment()->sync($data['equipment']);

        return $this->done();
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
        ]);
        $request->user()->profile()->update($data);

        return $this->done();
    }

    private function done(): RedirectResponse
    {
        return redirect()->route('profile.edit')->with('status', __('profile.saved').' '.__('profile.applies_next'));
    }
}

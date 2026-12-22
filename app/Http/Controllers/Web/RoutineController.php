<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Program\Actions\SaveRoutine;
use App\Domain\Program\Queries\ProgramOverview;
use App\Domain\Training\Actions\StartFreeSession;
use App\Http\Controllers\Controller;
use App\Http\Requests\RoutineRequest;
use App\Models\Exercise;
use App\Models\Routine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** CUS-01..05: rutinitas buatan pengguna dan sesi bebas. */
final class RoutineController extends Controller
{
    public function index(Request $request): View
    {
        return view('routines.index', ['routines' => $request->user()->routines()->with('exercises.exercise.images')->latest('updated_at')->get()]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->routines()->count() >= (int) config('training.routines.max_per_user')) {
            return redirect()->route('routines')->with('status', __('routines.limit'));
        }
        $from = $request->integer('exercise') ? Exercise::where('is_active', true)->find($request->integer('exercise')) : null;

        return $this->form(new Routine, $from ? [$this->row($from->id)] : []);
    }

    public function store(RoutineRequest $request, SaveRoutine $save): RedirectResponse
    {
        abort_if($request->user()->routines()->count() >= (int) config('training.routines.max_per_user'), 422, __('routines.limit'));
        $save->handle($request->user(), $request->validated());

        return redirect()->route('routines')->with('status', __('routines.saved'));
    }

    public function edit(Routine $routine): View
    {
        Gate::authorize('manage', $routine);

        return $this->form($routine, $routine->exercises->map(fn ($e) => $this->row($e->exercise_id, $e->sets, $e->reps, $e->rest_seconds))->all());
    }

    public function update(RoutineRequest $request, Routine $routine, SaveRoutine $save): RedirectResponse
    {
        Gate::authorize('manage', $routine);
        $save->handle($request->user(), $request->validated(), $routine);

        return redirect()->route('routines')->with('status', __('routines.saved'));
    }

    public function destroy(Routine $routine): RedirectResponse
    {
        Gate::authorize('manage', $routine);
        $routine->delete();

        return redirect()->route('routines')->with('status', __('routines.deleted'));
    }

    /** CUS-01: salin satu jenis sesi program menjadi rutinitas yang bisa diubah bebas. */
    public function fromProgram(Request $request, string $type, ProgramOverview $overview, SaveRoutine $save): RedirectResponse
    {
        $user = $request->user();
        $program = $user->activeProgram;
        abort_unless($program !== null && in_array($type, $program->sessionTypes(), true), 404);
        if ($user->routines()->count() >= (int) config('training.routines.max_per_user')) {
            return redirect()->route('routines')->with('status', __('routines.limit'));
        }
        $rows = $overview->exercises($program, $type)->take((int) config('training.routines.max_exercises'))
            ->map(fn ($pe) => ['exercise_id' => $pe->exercise_id, 'sets' => $pe->sets, 'reps' => $pe->rep_max, 'rest_seconds' => $pe->rest_seconds])->values()->all();
        $routine = $save->handle($user, ['name' => __('routines.copy_name', ['name' => workout_name($type, $program->split)]), 'exercises' => $rows]);

        return redirect()->route('routines.edit', $routine)->with('status', __('routines.copied'));
    }

    public function start(Request $request, Routine $routine, StartFreeSession $start): RedirectResponse
    {
        Gate::authorize('manage', $routine);
        abort_if($routine->exercises()->doesntExist(), 422);

        return redirect()->route('session.show', $start->handle($request->user(), $routine, (string) Str::uuid()));
    }

    /** @param list<array<string, int>> $rows */
    private function form(Routine $routine, array $rows): View
    {
        $catalog = Exercise::where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_id', 'equipment_category'])
            ->map(fn (Exercise $e) => ['id' => $e->id, 'name' => $e->displayName(), 'alt' => $e->name_id ? $e->name_en : '', 'eq' => $e->equipment_category])->values();

        return view('routines.form', ['routine' => $routine, 'rows' => old('exercises', $rows), 'catalog' => $catalog]);
    }

    /** @return array<string, int> */
    private function row(int $exerciseId, ?int $sets = null, ?int $reps = null, ?int $rest = null): array
    {
        return [
            'exercise_id' => $exerciseId, 'sets' => $sets ?? (int) config('training.routines.default_sets'),
            'reps' => $reps ?? (int) config('training.routines.default_reps'), 'rest_seconds' => $rest ?? (int) config('training.routines.default_rest'),
        ];
    }
}

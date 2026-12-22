<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Progress\Queries\ProgressQueries;
use App\Http\Controllers\Controller;
use App\Models\Exercise;
use App\Models\WorkoutSession;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class ProgressController extends Controller
{
    public function index(ProgressQueries $q): View
    {
        $user = request()->user();
        $program = $user->activeProgram;

        return view('progress.index', [
            'weeks' => $program ? $q->weeklyConsistency($user, $program) : [],
            'exercises' => $q->exercises($user),
            'records' => $q->personalRecords($user),
            'history' => $q->history($user, 10),
        ]);
    }

    public function exercise(Exercise $exercise, ProgressQueries $q): View
    {
        $detail = $q->exerciseDetail(request()->user(), $exercise->id);
        abort_if($detail === null, 404);

        return view('progress.exercise', ['detail' => $detail, 'exercise' => $exercise]);
    }

    public function history(ProgressQueries $q): View
    {
        return view('progress.history', ['sessions' => $q->history(request()->user(), 100)]);
    }

    public function session(WorkoutSession $session): View
    {
        Gate::authorize('access', $session);
        $session->load('exercises.exercise', 'exercises.sets');

        return view('progress.session', ['session' => $session]);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Progress\Actions\AwardAchievements;
use App\Domain\Progress\Queries\ProgressQueries;
use App\Http\Controllers\Controller;
use App\Models\Exercise;
use App\Models\WorkoutSession;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class ProgressController extends Controller
{
    public function index(ProgressQueries $q, AwardAchievements $award): View
    {
        $user = request()->user();
        $award->handle($user); // susulan untuk riwayat lama
        $program = $user->activeProgram;

        return view('progress.index', [
            'weeks' => $program ? $q->weeklyConsistency($user, $program) : [],
            'volume' => $q->weeklyVolume($user),
            'exercises' => $q->exercises($user),
            'records' => $q->personalRecords($user),
            'history' => $q->history($user, 10),
            'achievements' => $user->achievements()->pluck('created_at', 'code')->all(),
        ]);
    }

    public function exercise(Exercise $exercise, ProgressQueries $q): View
    {
        $range = in_array(request('range'), ['4', '12'], true) ? (int) request('range') : null;
        abort_if($q->exerciseDetail(request()->user(), $exercise->id) === null, 404);
        $detail = $q->exerciseDetail(request()->user(), $exercise->id, $range) ?? $q->exerciseDetail(request()->user(), $exercise->id);

        return view('progress.exercise', ['detail' => $detail, 'exercise' => $exercise, 'range' => $range]);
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

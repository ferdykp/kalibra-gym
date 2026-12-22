<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Training\Actions\StartSession;
use App\Http\Controllers\Controller;
use App\Models\WorkoutSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class SessionController extends Controller
{
    public function start(Request $request, StartSession $start): RedirectResponse
    {
        $session = $start->handle($request->user(), (string) Str::uuid());

        return redirect()->route('session.show', $session);
    }

    public function show(WorkoutSession $session): View
    {
        Gate::authorize('access', $session);

        return view('session.show', ['session' => $session]);
    }
}

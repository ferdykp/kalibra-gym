<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Domain\Training\Actions\ApplySyncOps;
use App\Domain\Training\Actions\StartSession;
use App\Domain\Training\Queries\SessionSnapshot;
use App\Http\Controllers\Controller;
use App\Models\WorkoutSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class SessionController extends Controller
{
    public function store(Request $request, StartSession $start, SessionSnapshot $snapshot): JsonResponse
    {
        $data = $request->validate(['client_uuid' => 'required|uuid']);
        $session = $start->handle($request->user(), $data['client_uuid']);

        return response()->json($snapshot->toArray($session), 201);
    }

    public function show(WorkoutSession $session, SessionSnapshot $snapshot): JsonResponse
    {
        Gate::authorize('access', $session);

        return response()->json($snapshot->toArray($session));
    }

    public function sync(Request $request, WorkoutSession $session, ApplySyncOps $apply, SessionSnapshot $snapshot): JsonResponse
    {
        Gate::authorize('access', $session);
        $data = $request->validate([
            'ops' => 'required|array|max:200',
            'ops.*.op_id' => 'required|uuid',
            'ops.*.type' => 'required|string|max:30',
            'ops.*.at' => 'required|date',
            'ops.*.payload' => 'nullable|array',
        ]);
        $results = $apply->handle($session, $data['ops']);
        if (! WorkoutSession::whereKey($session->id)->exists()) { // dibatalkan
            return response()->json(['results' => $results, 'session' => ['status' => 'cancelled', 'evaluated' => false], 'summary' => null]);
        }
        $session->refresh();

        return response()->json([
            'results' => $results,
            'session' => ['status' => $session->status, 'evaluated' => $session->evaluated_at !== null],
            'summary' => $session->evaluated_at !== null ? $snapshot->summary($session) : null,
        ]);
    }
}

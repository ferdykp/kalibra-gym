<?php

declare(strict_types=1);

namespace App\Domain\Profile\Actions;

use App\Models\Adjustment;
use App\Models\Offer;
use App\Models\User;
use App\Models\WorkoutSession;

/** Semua data milik pengguna dalam satu berkas JSON (tanpa password atau token). */
final class ExportUserData
{
    /** @return array<string, mixed> */
    public function handle(User $user): array
    {
        $user->load(['profile', 'equipment', 'exercisePreferences', 'exerciseNotes', 'achievements']);

        return [
            'exported_at' => now()->toIso8601String(),
            'app' => config('app.name'),
            'account' => ['name' => $user->name, 'email' => $user->email, 'created_at' => $user->created_at?->toIso8601String()],
            'profile' => $user->profile?->only(['goal', 'days_per_week', 'requested_days_per_week', 'training_days', 'session_minutes', 'birth_year', 'sex', 'height_cm', 'weight_kg', 'timezone', 'disclaimer_accepted_at', 'onboarded_at']),
            'equipment' => $user->equipment->pluck('code')->all(),
            'exercise_preferences' => $user->exercisePreferences->map->only(['exercise_id', 'status'])->all(),
            'exercise_notes' => $user->exerciseNotes->map->only(['exercise_id', 'note'])->all(),
            'achievements' => $user->achievements->map->only(['code', 'created_at'])->all(),
            'routines' => $user->routines()->with('exercises.exercise:id,source_ref,name_en')->get()->map(fn ($r) => ['name' => $r->name, 'exercises' => $r->exercises->map(fn ($e) => ['exercise' => $e->exercise->name_en, 'sets' => $e->sets, 'reps' => $e->reps, 'rest_seconds' => $e->rest_seconds])->all()])->all(),
            'body_weights' => $user->bodyWeights()->orderBy('measured_on')->get()->map(fn ($w) => ['date' => $w->measured_on->toDateString(), 'weight_kg' => $w->weight_kg])->all(),
            'programs' => $user->programs()->with('exercises.exercise:id,source_ref,name_en,name_id')->get()->map(fn ($p) => $p->toArray())->all(),
            'sessions' => WorkoutSession::where('user_id', $user->id)->with('exercises.sets', 'exercises.exercise:id,source_ref,name_en,name_id')->orderBy('started_at')->get()->map(fn ($s) => $s->toArray())->all(),
            'adjustments' => Adjustment::where('user_id', $user->id)->orderBy('id')->get()->toArray(),
            'offers' => Offer::where('user_id', $user->id)->orderBy('id')->get()->toArray(),
        ];
    }
}

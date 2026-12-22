<?php

declare(strict_types=1);

namespace App\Domain\Profile\Actions;

use App\Domain\Profile\Data\OnboardingData;
use App\Domain\Program\Actions\CreateProgram;
use App\Domain\Training\Data\TrainingConfig;
use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** US-02, STR-01. Gagal membuat program (GEN-04) membatalkan seluruh penyimpanan. */
final class CompleteOnboarding
{
    public function __construct(private CreateProgram $createProgram, private TrainingConfig $config) {}

    public function handle(User $user, OnboardingData $d): Program
    {
        return DB::transaction(function () use ($user, $d) {
            $allowed = $this->config->get('frequency.allowed');
            $days = min($d->requestedDays, max($allowed));

            $profile = $user->profile()->updateOrCreate([], [
                'goal' => $d->goal, 'days_per_week' => $days, 'requested_days_per_week' => $d->requestedDays,
                'session_minutes' => $d->sessionMinutes, 'training_days' => $d->trainingDays !== [] ? array_slice($d->trainingDays, 0, $days) : null, 'birth_year' => $d->birthYear, 'height_cm' => $d->heightCm, 'weight_kg' => $d->weightKg,
            ]);
            $user->equipment()->sync($d->equipmentIds);
            $user->exercisePreferences()->where('status', 'avoid')->delete();
            foreach (array_unique($d->avoidExerciseIds) as $id) {
                $user->exercisePreferences()->updateOrCreate(['exercise_id' => $id], ['status' => 'avoid']);
            }

            $program = $this->createProgram->handle($user, $profile);
            $profile->update(['onboarded_at' => now()]);

            return $program;
        });
    }
}

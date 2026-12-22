<?php

declare(strict_types=1);

namespace App\Domain\Program\Actions;

use App\Models\Routine;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** CUS-01: buat atau perbarui rutinitas pengguna; daftar exercise diganti seluruhnya. */
final class SaveRoutine
{
    /** @param array{name: string, exercises: array<int, array{exercise_id: int|string, sets: int|string, reps: int|string, rest_seconds: int|string}>} $data */
    public function handle(User $user, array $data, ?Routine $routine = null): Routine
    {
        return DB::transaction(function () use ($user, $data, $routine) {
            $routine ??= new Routine(['user_id' => $user->id]);
            $routine->fill(['name' => trim($data['name'])])->save();
            $routine->exercises()->delete();
            foreach (array_values($data['exercises']) as $i => $e) {
                $routine->exercises()->create([
                    'exercise_id' => (int) $e['exercise_id'], 'position' => $i + 1,
                    'sets' => (int) $e['sets'], 'reps' => (int) $e['reps'], 'rest_seconds' => (int) $e['rest_seconds'],
                ]);
            }

            return $routine;
        });
    }
}

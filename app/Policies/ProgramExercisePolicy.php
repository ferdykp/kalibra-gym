<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ProgramExercise;
use App\Models\User;

final class ProgramExercisePolicy
{
    public function update(User $user, ProgramExercise $e): bool
    {
        return $e->program()->where('user_id', $user->id)->exists();
    }
}

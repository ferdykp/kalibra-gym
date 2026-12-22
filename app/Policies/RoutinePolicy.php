<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Routine;
use App\Models\User;

final class RoutinePolicy
{
    public function manage(User $user, Routine $routine): bool
    {
        return $routine->user_id === $user->id;
    }
}

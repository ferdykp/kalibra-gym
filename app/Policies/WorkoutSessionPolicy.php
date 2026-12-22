<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\WorkoutSession;

final class WorkoutSessionPolicy
{
    public function access(User $user, WorkoutSession $session): bool
    {
        return $session->user_id === $user->id;
    }
}

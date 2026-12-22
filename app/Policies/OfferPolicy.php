<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Offer;
use App\Models\User;

final class OfferPolicy
{
    public function respond(User $user, Offer $offer): bool
    {
        return $offer->user_id === $user->id;
    }
}

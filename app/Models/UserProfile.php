<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserProfile extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['disclaimer_accepted_at' => 'datetime', 'onboarded_at' => 'datetime', 'weight_kg' => 'float', 'training_days' => 'array', 'focus_areas' => 'array'];
    }
}

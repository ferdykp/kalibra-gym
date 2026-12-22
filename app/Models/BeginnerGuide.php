<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BeginnerGuide extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['setup' => 'array', 'steps' => 'array', 'mistakes' => 'array', 'stop' => 'array', 'published_at' => 'datetime'];
    }
}

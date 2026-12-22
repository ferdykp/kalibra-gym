<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $measured_on
 * @property float $weight_kg
 */
class BodyWeight extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['measured_on' => 'date', 'weight_kg' => 'float'];
    }
}

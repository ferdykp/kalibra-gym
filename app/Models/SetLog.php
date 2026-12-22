<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $client_at
 */
class SetLog extends Model
{
    protected $guarded = [];

    /** @return BelongsTo<SessionExercise, $this> */
    public function sessionExercise(): BelongsTo
    {
        return $this->belongsTo(SessionExercise::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['weight_kg' => 'float', 'technique_flag' => 'bool', 'client_at' => 'datetime'];
    }
}

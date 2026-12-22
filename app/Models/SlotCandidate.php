<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlotCandidate extends Model
{
    protected $guarded = [];

    /** @return BelongsTo<MovementSlot, $this> */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(MovementSlot::class, 'movement_slot_id');
    }

    /** @return BelongsTo<Exercise, $this> */
    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }
}

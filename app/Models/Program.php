<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Training\Rules\ExperiencePlan;
use App\Domain\Training\Rules\SessionSequencer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $started_at
 * @property Carbon|null $last_session_finished_at
 * @property Carbon|null $graduated_at
 * @property Carbon|null $graduation_seen_at
 * @property array<int, int> $phase_boundaries
 */
class Program extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'phase_boundaries' => 'array', 'started_at' => 'datetime', 'last_session_finished_at' => 'datetime', 'graduated_at' => 'datetime', 'graduation_seen_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<ProgramExercise, $this> */
    public function exercises(): HasMany
    {
        return $this->hasMany(ProgramExercise::class);
    }

    /** @return list<string> jenis sesi yang bergantian (A/B, atau A/B/C untuk Push/Pull/Legs) */
    public function sessionTypes(): array
    {
        return ExperiencePlan::sessionTypes($this->split ?? 'full_body');
    }

    /** STR-03/EXP-05: jenis sesi untuk nomor urut sesi tertentu. */
    public function typeFor(int $sequenceNo): string
    {
        return (new SessionSequencer)->typeFor($sequenceNo, count($this->sessionTypes()));
    }
}

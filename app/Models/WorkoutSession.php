<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $evaluated_at
 */
class WorkoutSession extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'finished_at' => 'datetime', 'evaluated_at' => 'datetime', 'counted' => 'bool', 'deload' => 'bool'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /** @return HasMany<SessionExercise, $this> */
    public function exercises(): HasMany
    {
        return $this->hasMany(SessionExercise::class)->orderBy('position');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** CUS-01: sesi bebas dari rutinitas, di luar urutan program. */
    public function isFree(): bool
    {
        return $this->kind === 'free';
    }

    /** Nama tampilan: nama rutinitas untuk sesi bebas, selain itu nama latihan menurut split program sesi itu (bukan program aktif). */
    public function displayName(): string
    {
        return $this->isFree()
            ? ($this->routine->name ?? __('program.routine_default'))
            : workout_name($this->session_type, $this->program->split ?? null);
    }

    /** Label lencana bulat: 1/2, U/L, PS/PL/LG; sesi bebas memakai CU. */
    public function badge(): string
    {
        return $this->isFree() ? 'CU' : workout_number($this->session_type, $this->program->split ?? null);
    }

    /** @return BelongsTo<Routine, $this> */
    public function routine(): BelongsTo
    {
        return $this->belongsTo(Routine::class);
    }

    /** @return BelongsTo<Program, $this> */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
}

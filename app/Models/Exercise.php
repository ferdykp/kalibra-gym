<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Exercise extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['instructions_en' => 'array', 'needs_supervision' => 'bool', 'is_active' => 'bool'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function displayName(): string
    {
        return $this->name_id ?? $this->name_en;
    }

    /** @return HasMany<ExerciseImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ExerciseImage::class)->orderBy('position');
    }

    /** @return BelongsTo<ExerciseSource, $this> */
    public function source(): BelongsTo
    {
        return $this->belongsTo(ExerciseSource::class, 'exercise_source_id');
    }

    /** @return HasOne<BeginnerGuide, $this> */
    public function guide(): HasOne
    {
        return $this->hasOne(BeginnerGuide::class);
    }

    /** @return BelongsToMany<Muscle, $this> */
    public function muscles(): BelongsToMany
    {
        return $this->belongsToMany(Muscle::class)->withPivot('role');
    }

    /** FULLTEXT di MySQL, LIKE di driver lain (SQLite untuk test/lokal). */
    /** Sinonim sehari-hari → kode otot sumber (pencarian berbahasa Indonesia). */
    public const MUSCLE_SYNONYMS = [
        'pantat' => ['glutes'], 'bokong' => ['glutes'], 'abs' => ['abdominals'], 'sixpack' => ['abdominals'], 'perut' => ['abdominals'],
        'dada' => ['chest'], 'bahu' => ['shoulders'], 'pundak' => ['shoulders', 'traps'], 'punggung' => ['lats', 'middle back', 'lower back', 'traps'],
        'sayap' => ['lats'], 'kaki' => ['quadriceps', 'hamstrings', 'glutes', 'calves', 'adductors', 'abductors'], 'paha' => ['quadriceps', 'hamstrings', 'adductors', 'abductors'],
        'betis' => ['calves'], 'lengan' => ['biceps', 'triceps', 'forearms'], 'bisep' => ['biceps'], 'trisep' => ['triceps'], 'tangan' => ['biceps', 'triceps', 'forearms'],
    ];

    /**
     * Cari nama (Indonesia/Inggris) atau otot ("dada", "paha", "perut"). FULLTEXT di MySQL, LIKE di driver lain.
     *
     * @param  Builder<Exercise>  $q
     * @return Builder<Exercise>
     */
    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }
        $like = '%'.addcslashes($term, '%_\\').'%';
        $codes = self::MUSCLE_SYNONYMS[mb_strtolower($term)] ?? [];

        return $q->where(function (Builder $w) use ($term, $like, $codes) {
            if (DB::getDriverName() === 'mysql') {
                $w->whereRaw('MATCH(name_en, name_id) AGAINST (? IN BOOLEAN MODE)', [$term.'*']);
            } else {
                $w->where('name_en', 'like', $like)->orWhere('name_id', 'like', $like);
            }
            $w->orWhereHas('muscles', fn (Builder $m) => $m->where('exercise_muscle.role', 'primary')
                ->where(fn (Builder $mm) => $mm->where('muscles.name_id', 'like', $like)->orWhere('muscles.group', 'like', $like)->orWhereIn('muscles.code', $codes)));
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Program\Queries;

use App\Models\SlotCandidate;
use App\Models\User;

/**
 * STR-08: pemanasan cardio ringan di awal sesi. Alat dipilih dari kandidat slot CARDIO
 * (urut prioritas) yang alatnya dimiliki pengguna; tanpa alat cardio → pemanasan tanpa alat.
 */
final class WarmupPlan
{
    public function __construct(private readonly CandidateCatalog $catalog) {}

    /** @return array{name: string, minutes: int, images: list<string>, slug: ?string, body: string} */
    public function for(User $user): array
    {
        $minutes = (int) config('training.duration.warmup_minutes');
        $owned = $user->equipment()->pluck('code')->all();
        $pick = SlotCandidate::with('exercise.images')
            ->whereHas('slot', fn ($q) => $q->where('code', 'CARDIO'))
            ->orderBy('priority')->get()
            ->first(fn (SlotCandidate $c) => $this->catalog->requirementsMet($c->exercise_id, $owned));

        if ($pick === null) {
            return ['name' => __('session.warmup_bodyweight'), 'minutes' => $minutes, 'images' => [], 'slug' => null, 'body' => __('session.warmup_bodyweight_body', ['n' => $minutes])];
        }

        return [
            'name' => $pick->exercise->displayName(), 'minutes' => $minutes, 'slug' => $pick->exercise->slug,
            'images' => $pick->exercise->images->take(2)->map(fn ($i) => $i->url())->filter()->values()->all(),
            'body' => __('session.warmup_body', ['n' => $minutes]),
        ];
    }
}

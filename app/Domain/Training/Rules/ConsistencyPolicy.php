<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

use App\Domain\Training\Data\ConsistencyWeek;
use App\Domain\Training\Data\OfferProposal;
use App\Domain\Training\Data\TrainingConfig;
use Carbon\CarbonImmutable;

/** ADJ-08, ADJ-11 */
final class ConsistencyPolicy
{
    public function __construct(private TrainingConfig $config) {}

    /** @param list<ConsistencyWeek> $weeks minggu kalender selesai, terlama dulu; dua terakhir dipakai */
    public function shouldOffer(array $weeks, ?CarbonImmutable $lastOfferAt, CarbonImmutable $today): bool
    {
        if (count($weeks) < 2) {
            return false;
        }
        if ($lastOfferAt !== null && $lastOfferAt->startOfDay()->diffInDays($today->startOfDay()) < $this->config->int('consistency.cooldown_days')) {
            return false;
        }
        foreach (array_slice($weeks, -2) as $w) {
            if (! $w->full || $w->planned <= 0 || $w->counted / $w->planned >= $this->config->float('consistency.min_ratio') - 1e-9) {
                return false;
            }
        }

        return true;
    }

    /** Frekuensi 3 → tawarkan 2x; sudah 2x → hanya durasi lebih pendek (tipe `frequency_down`, payload `shorter_duration`). */
    public function proposal(int $currentFrequency): OfferProposal
    {
        return $currentFrequency >= 3
            ? new OfferProposal('frequency_down', ['from' => 3, 'to' => 2])
            : new OfferProposal('frequency_down', ['shorter_duration' => true]);
    }
}

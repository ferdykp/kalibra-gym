<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

use App\Domain\Training\Data\TrainingConfig;

/**
 * FOC-01..03 (docs/02 §3.14): area fokus pilihan pengguna menambah volume untuk gerakan yang otot utamanya ada di area itu.
 */
final class FocusPolicy
{
    public function __construct(private TrainingConfig $config) {}

    /**
     * FOC-01: area sah, unik, maksimal `focus.max_regions`.
     *
     * @param  array<int, mixed>  $areas
     * @return list<string>
     */
    public function sanitize(array $areas): array
    {
        $valid = array_keys($this->config->get('focus.regions'));

        return array_slice(array_values(array_unique(array_filter($areas, fn ($a) => is_string($a) && in_array($a, $valid, true)))), 0, $this->config->int('focus.max_regions'));
    }

    /**
     * FOC-02: +`focus.extra_sets` set kerja (maks `focus.max_sets`) bila otot utama gerakan ada di salah satu area fokus; tidak di fase 1.
     *
     * @param  list<string>  $primaryMuscles
     * @param  list<string>  $focus
     */
    public function sets(int $baseSets, array $primaryMuscles, array $focus, int $phase): int
    {
        if ($phase < 2 || $focus === []) {
            return $baseSets;
        }
        $regions = $this->config->get('focus.regions');
        foreach ($focus as $area) {
            if (array_intersect($regions[$area] ?? [], $primaryMuscles) !== []) {
                return max($baseSets, min($baseSets + $this->config->int('focus.extra_sets'), $this->config->int('focus.max_sets')));
            }
        }

        return $baseSets;
    }
}

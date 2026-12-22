<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

use App\Domain\Training\Data\TrainingConfig;

final class PhaseCalculator
{
    public function __construct(private TrainingConfig $config) {}

    /** @return list<int> batas atas sesi fase 1..3 (STR-04) */
    public function boundaries(int $freq): array
    {
        return array_map(fn (int $m) => $freq * $m, $this->config->weekMultipliers());
    }

    /** @param list<int> $b */
    public function phaseFor(int $counted, array $b): int
    {
        $phase = 1;
        foreach ($b as $limit) {
            if ($counted >= $limit) {
                $phase++;
            }
        }

        return $phase;
    }

    /** STR-05 */
    public function isCounted(int $planned, int $done): bool
    {
        return $planned > 0 && $done / $planned >= $this->config->float('session.count_threshold') - 1e-9;
    }

    /**
     * STR-06: hitung ulang batas setelah frekuensi berubah.
     *
     * @param  list<int>  $b  batas lama
     * @return list<int>
     */
    public function rebound(array $b, int $counted, int $newFreq): array
    {
        $current = $this->phaseFor($counted, $b) - 1; // indeks batas fase berjalan
        $new = $this->boundaries($newFreq);
        $prev = 0;
        foreach ($new as $i => $limit) {
            if ($i === $current) {
                $limit = max($limit, $counted + 1);
            }
            $new[$i] = $limit = max($limit, $prev);
            $prev = $limit;
        }

        return $new;
    }
}

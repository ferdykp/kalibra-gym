<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

use App\Domain\Training\Data\TrainingConfig;

final class PhaseCalculator
{
    public function __construct(private TrainingConfig $config) {}

    /**
     * Batas atas sesi fase 1..3 (STR-04). EXP-02: fase sebelum fase awal dilewati (batas 0).
     *
     * @return list<int>
     */
    public function boundaries(int $freq, int $startPhase = 1): array
    {
        return array_map(fn (int $m, int $i) => $i < $startPhase - 1 ? 0 : $freq * $m, $this->config->weekMultipliers(), array_keys($this->config->weekMultipliers()));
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
            if (($b[$i] ?? null) === 0) { // EXP-02: fase yang dilewati tetap dilewati
                $new[$i] = 0;

                continue;
            }
            if ($i === $current) {
                $limit = max($limit, $counted + 1);
            }
            $new[$i] = $limit = max($limit, $prev);
            $prev = $limit;
        }

        return $new;
    }
}

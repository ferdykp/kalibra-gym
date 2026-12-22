<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

use App\Domain\Training\Data\TrainingConfig;

/**
 * DEL-01..03 (docs/02 §3.9): minggu deload terjadwal untuk level menengah/mahir.
 * - DEL-01 Setiap N minggu (N per level; pemula tidak memakai deload di 12 minggu pertama),
 *   minggu ke-N dihitung dari sesi yang dihitung: minggu = floor(dihitung / hari per minggu).
 * - DEL-02 Di sesi deload: set kerja −1 (minimal 1) dan beban × faktor, dibulatkan ke bawah ke step (≥ beban minimum).
 * - DEL-03 Sesi deload tidak dievaluasi untuk progresi (target program tidak berubah).
 */
final class DeloadPolicy
{
    public function __construct(private TrainingConfig $config) {}

    public function everyWeeks(string $experience): ?int
    {
        $v = $this->config->get('deload.every_weeks')[$experience] ?? null;

        return $v === null ? null : (int) $v;
    }

    /** CYC-01: setelah lulus (fase 4) program terus berjalan; level tanpa deload mendapat deload berkala. */
    public function afterGraduation(?int $current): int
    {
        return $current ?? $this->config->int('deload.graduated_every_weeks');
    }

    public function isDeload(int $countedSessions, int $daysPerWeek, ?int $every): bool
    {
        if ($every === null || $every < 2 || $daysPerWeek < 1) {
            return false;
        }
        $week = intdiv($countedSessions, $daysPerWeek); // 0 = minggu pertama

        return $week % $every === $every - 1;
    }

    /** @return array{0: int, 1: ?float} [set, beban] untuk sesi deload */
    public function adjust(int $sets, ?float $weight, ?float $step, ?float $min): array
    {
        $sets = max(1, $sets - $this->config->int('deload.set_reduction'));
        if ($weight === null) {
            return [$sets, null];
        }
        $w = $weight * $this->config->float('deload.weight_factor');
        if ($step !== null && $step > 0) {
            $w = floor(round($w / $step, 6)) * $step;
        }

        return [$sets, round(max($min ?? 0.0, $w), 2)];
    }

    /** VAR-01: tawarkan variasi gerakan aksesori setelah cukup sering dilakukan. */
    public function varietyDue(int $exposures, int $slotPosition): bool
    {
        return $slotPosition >= $this->config->int('variety.min_slot') && $exposures >= $this->config->int('variety.after_exposures');
    }
}

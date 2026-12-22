<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

use App\Domain\Training\Data\TrainingConfig;

/**
 * EXP-01..04 (docs/02 §3.8): tingkat pengalaman → fase awal, jenis split, dan batas frekuensi.
 * - none: full body mulai fase 1 (alur pemula).
 * - novice (1–6 bulan): full body mulai fase 2.
 * - intermediate (≥6 bulan rutin): mulai fase 3; Upper/Lower bila ≥4 hari, selain itu full body.
 * - advanced (≥2 tahun): mulai fase 3; Push/Pull/Legs bila ≥3 hari (EXP-05), selain itu full body.
 */
final class ExperiencePlan
{
    public const LEVELS = ['none', 'novice', 'intermediate', 'advanced'];

    public function __construct(private TrainingConfig $config) {}

    public function startPhase(string $experience): int
    {
        return (int) ($this->config->get('experience.start_phase')[$experience] ?? 1);
    }

    /** @return list<int> */
    public function allowedDays(string $experience): array
    {
        return array_map('intval', $this->config->get(match ($experience) {
            'intermediate' => 'frequency.allowed_intermediate',
            'advanced' => 'frequency.allowed_advanced',
            default => 'frequency.allowed',
        }));
    }

    public function days(string $experience, int $requested): int
    {
        $allowed = $this->allowedDays($experience);

        return max(min($allowed), min($requested, max($allowed)));
    }

    public function split(string $experience, int $days): string
    {
        return match (true) {
            $experience === 'advanced' && $days >= $this->config->int('experience.ppl_min_days') => 'ppl',
            $experience === 'intermediate' && $days >= $this->config->int('experience.upper_lower_min_days') => 'upper_lower',
            default => 'full_body',
        };
    }

    /**
     * Awalan kode slot per jenis sesi.
     *
     * @return list<string>
     */
    public static function slotPrefixes(string $split): array
    {
        return match ($split) {
            'upper_lower' => ['U', 'L'],
            'ppl' => ['P', 'Q', 'G'],
            default => ['A', 'B'],
        };
    }

    /**
     * Jenis sesi (session_type) yang bergantian di split ini.
     *
     * @return list<string>
     */
    public static function sessionTypes(string $split): array
    {
        return $split === 'ppl' ? ['A', 'B', 'C'] : ['A', 'B'];
    }
}

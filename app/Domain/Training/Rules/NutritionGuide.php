<?php

declare(strict_types=1);

namespace App\Domain\Training\Rules;

use App\Domain\Training\Data\TrainingConfig;

/**
 * NUT-01..03 (docs/02 §3.10): estimasi kasar kebutuhan harian, bukan saran medis.
 * - NUT-01 Protein = berat × g/kg per tujuan (dibulatkan ke 5 g).
 * - NUT-02 Kalori (bila jenis kelamin, tinggi, dan umur ada) = Mifflin-St Jeor × faktor aktivitas (hari latihan) × (1 + penyesuaian tujuan), dibulatkan ke 50 kkal.
 * - NUT-03 Air = berat × ml/kg (dibulatkan ke 0,1 L).
 */
final class NutritionGuide
{
    public function __construct(private TrainingConfig $config) {}

    /** @return array{protein_g: int, water_l: float, kcal: ?int}|null */
    public function for(?float $weightKg, string $goal, int $daysPerWeek, ?int $heightCm = null, ?int $age = null, ?string $sex = null): ?array
    {
        if ($weightKg === null || $weightKg <= 0) {
            return null;
        }
        $perKg = (float) ($this->config->get('nutrition.protein_g_per_kg')[$goal] ?? 1.6);
        $protein = (int) (round($weightKg * $perKg / 5) * 5);
        $water = round($weightKg * $this->config->int('nutrition.water_ml_per_kg') / 1000, 1);

        $kcal = null;
        if ($heightCm !== null && $age !== null && in_array($sex, ['male', 'female'], true)) {
            $bmr = 10 * $weightKg + 6.25 * $heightCm - 5 * $age + ($sex === 'male' ? 5 : -161);
            $factors = $this->config->get('nutrition.activity_factor');
            $factor = (float) ($factors[max(2, min(6, $daysPerWeek))] ?? 1.45);
            $adjust = (float) ($this->config->get('nutrition.calorie_adjust')[$goal] ?? 0.0);
            $kcal = (int) (round($bmr * $factor * (1 + $adjust) / 50) * 50);
        }

        return ['protein_g' => $protein, 'water_l' => $water, 'kcal' => $kcal];
    }
}

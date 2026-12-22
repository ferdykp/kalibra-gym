<?php

declare(strict_types=1);

use App\Domain\Training\Rules\DeloadPolicy;
use App\Domain\Training\Rules\NutritionGuide;

it('DEL-01: minggu deload setiap N minggu, tidak ada deload untuk pemula', function () {
    $d = new DeloadPolicy(trainingConfig());

    expect($d->everyWeeks('none'))->toBeNull()->and($d->everyWeeks('intermediate'))->toBe(6)->and($d->everyWeeks('advanced'))->toBe(5)
        // 4 hari/minggu, setiap 6 minggu: minggu ke-6 = sesi dihitung 20..23
        ->and($d->isDeload(19, 4, 6))->toBeFalse()
        ->and($d->isDeload(20, 4, 6))->toBeTrue()
        ->and($d->isDeload(23, 4, 6))->toBeTrue()
        ->and($d->isDeload(24, 4, 6))->toBeFalse()
        ->and($d->isDeload(44, 4, 6))->toBeTrue()
        ->and($d->isDeload(20, 4, null))->toBeFalse();
});

it('DEL-02: set −1 (min 1), beban × 0,9 dibulatkan ke bawah ke step, tidak di bawah minimum', function () {
    $d = new DeloadPolicy(trainingConfig());

    expect($d->adjust(3, 50.0, 5.0, 5.0))->toBe([2, 45.0])
        ->and($d->adjust(3, 22.5, 2.5, 20.0))->toBe([2, 20.0])
        ->and($d->adjust(1, 12.0, 2.0, 2.0))->toBe([1, 10.0])
        ->and($d->adjust(2, null, null, null))->toBe([1, null]);
});

it('VAR-01: variasi ditawarkan untuk slot aksesori setelah 8 kali', function () {
    $d = new DeloadPolicy(trainingConfig());

    expect($d->varietyDue(8, 6))->toBeTrue()->and($d->varietyDue(7, 6))->toBeFalse()->and($d->varietyDue(20, 2))->toBeFalse();
});

it('NUT-01..03: protein, air, dan kalori (Mifflin-St Jeor) dari profil', function () {
    $n = new NutritionGuide(trainingConfig());

    expect($n->for(null, 'muscle', 3))->toBeNull()
        ->and($n->for(70.0, 'muscle', 3))->toBe(['protein_g' => 125, 'water_l' => 2.5, 'kcal' => null])
        // pria 70 kg, 175 cm, 30 th: BMR 1648,75 × 1,45 × 1,10 = 2629,7 → 2650
        ->and($n->for(70.0, 'muscle', 3, 175, 30, 'male')['kcal'])->toBe(2650)
        // wanita 60 kg, 165 cm, 30 th, turun berat: BMR 1320,25 × 1,45 × 0,8 = 1531,5 → 1550
        ->and($n->for(60.0, 'fat_loss', 3, 165, 30, 'female'))->toBe(['protein_g' => 120, 'water_l' => 2.1, 'kcal' => 1550]);
});

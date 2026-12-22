<?php

declare(strict_types=1);

use App\Domain\Training\Rules\FocusPolicy;
use App\Domain\Training\Rules\OneRepMax;
use App\Domain\Training\Rules\WeightRounder;

it('FOC-01: area fokus disaring ke area sah, unik, maksimal 3', function () {
    $f = new FocusPolicy(trainingConfig());

    expect($f->sanitize(['chest', 'chest', 'arms', 'bogus', 'legs', 'abs']))->toBe(['chest', 'arms', 'legs'])
        ->and($f->sanitize([]))->toBe([])
        ->and($f->sanitize([null, 5]))->toBe([]);
});

it('FOC-02: +1 set untuk gerakan di area fokus mulai fase 2, maksimal 5 set', function () {
    $f = new FocusPolicy(trainingConfig());

    expect($f->sets(3, ['chest'], ['chest'], 2))->toBe(4)
        ->and($f->sets(3, ['triceps'], ['arms'], 3))->toBe(4)
        ->and($f->sets(3, ['quadriceps'], ['chest'], 3))->toBe(3)  // bukan area fokus
        ->and($f->sets(3, ['chest'], ['chest'], 1))->toBe(3)       // fase 1: tidak berubah
        ->and($f->sets(5, ['chest'], ['chest'], 3))->toBe(5)       // batas atas
        ->and($f->sets(3, ['chest'], [], 3))->toBe(3);
});

it('KNW-01: beban kerja dari set yang diketahui lewat Epley, dibulatkan ke bawah ke step', function () {
    $orm = new OneRepMax(new WeightRounder);

    expect($orm->epley(100, 1))->toBe(100.0)
        ->and(round($orm->epley(60, 5), 2))->toBe(70.0)
        ->and($orm->workingWeight(60, 5, 8, 2.5, 20))->toBe(55.0)   // 70 / 1,2667 = 55,26 → 55
        ->and($orm->workingWeight(60, 8, 8, 2.5, 20))->toBe(60.0)   // reps sama → beban sama
        ->and($orm->workingWeight(10, 5, 12, 2.5, 20))->toBe(20.0); // tidak di bawah minimum alat
});

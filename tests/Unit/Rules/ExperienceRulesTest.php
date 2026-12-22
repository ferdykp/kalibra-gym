<?php

declare(strict_types=1);

use App\Domain\Training\Data\CandidateView;
use App\Domain\Training\Data\MeasureType;
use App\Domain\Training\Rules\ExperiencePlan;
use App\Domain\Training\Rules\PhaseCalculator;
use App\Domain\Training\Rules\ProgramShape;
use App\Domain\Training\Rules\SessionSequencer;

it('EXP-02: fase awal per pengalaman, fase sebelumnya berbatas 0', function () {
    $plan = new ExperiencePlan(trainingConfig());
    $phases = new PhaseCalculator(trainingConfig());

    expect([$plan->startPhase('none'), $plan->startPhase('novice'), $plan->startPhase('intermediate')])->toBe([1, 2, 3])
        ->and($phases->boundaries(3))->toBe([6, 24, 36])
        ->and($phases->boundaries(3, 2))->toBe([0, 24, 36])
        ->and($phases->boundaries(4, 3))->toBe([0, 0, 48])
        ->and($phases->phaseFor(0, [0, 24, 36]))->toBe(2)
        ->and($phases->phaseFor(0, [0, 0, 48]))->toBe(3);
});

it('EXP-02 + STR-06: ganti frekuensi tidak menghidupkan lagi fase yang dilewati', function () {
    $phases = new PhaseCalculator(trainingConfig());

    expect($phases->rebound([0, 24, 36], 5, 2))->toBe([0, 16, 24])
        ->and($phases->phaseFor(5, $phases->rebound([0, 24, 36], 5, 2)))->toBe(2);
});

it('EXP-03/04: Upper/Lower hanya untuk menengah dengan ≥4 hari; batas hari per level', function () {
    $plan = new ExperiencePlan(trainingConfig());

    expect($plan->split('intermediate', 4))->toBe('upper_lower')
        ->and($plan->split('intermediate', 3))->toBe('full_body')
        ->and($plan->split('novice', 4))->toBe('full_body')
        ->and($plan->days('none', 5))->toBe(3)
        ->and($plan->days('intermediate', 5))->toBe(4)
        ->and($plan->days('intermediate', 2))->toBe(2)
        ->and(ExperiencePlan::slotPrefixes('upper_lower'))->toBe(['U', 'L']);
});

it('GEN-04 berlaku juga untuk slot Upper/Lower', function () {
    $shape = new ProgramShape;
    $c = fn (string $slot) => new CandidateView(1, $slot, 1, 1, [], MeasureType::WeightReps);
    $sel = ['U1' => $c('U1'), 'U2' => $c('U2'), 'U3' => $c('U3'), 'L1' => $c('L1'), 'L2' => null, 'L3' => null];

    expect($shape->validate($sel, [], ['U', 'L'])->ok)->toBeFalse()
        ->and($shape->validate([...$sel, 'L2' => $c('L2'), 'L3' => $c('L3')], [], ['U', 'L'])->ok)->toBeTrue();
});

it('EXP-05: Push/Pull/Legs untuk level mahir dengan ≥3 hari; urutan A → B → C', function () {
    $plan = new ExperiencePlan(trainingConfig());
    $seq = new SessionSequencer;

    expect($plan->split('advanced', 3))->toBe('ppl')
        ->and($plan->split('advanced', 2))->toBe('full_body')
        ->and($plan->startPhase('advanced'))->toBe(3)
        ->and($plan->days('advanced', 7))->toBe(6)
        ->and(ExperiencePlan::sessionTypes('ppl'))->toBe(['A', 'B', 'C'])
        ->and(ExperiencePlan::slotPrefixes('ppl'))->toBe(['P', 'Q', 'G'])
        ->and(array_map(fn ($n) => $seq->typeFor($n, 3), [1, 2, 3, 4, 5, 6, 7]))->toBe(['A', 'B', 'C', 'A', 'B', 'C', 'A'])
        ->and(array_map(fn ($n) => $seq->typeFor($n), [1, 2, 3]))->toBe(['A', 'B', 'A']);
});

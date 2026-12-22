<?php

declare(strict_types=1);

use App\Domain\Training\Data\Discomfort;
use App\Domain\Training\Data\Reserve;
use App\Domain\Training\Rules\CalibrationEngine;
use App\Domain\Training\Rules\WeightRounder;

$cases = vector('calibration_cases');

dataset('calibration', fn () => collect($cases['calibration'])->mapWithKeys(fn ($c) => [$c['name'] => [$c]])->all());
dataset('rounding', fn () => collect($cases['rounding'])->map(fn ($c) => [$c])->all());

it('lulus vector kalibrasi bersama PHP + JS', function (array $c) {
    $in = $c['input'];
    $flag = in_array($in['answer'], ['pain', 'uncomfortable'], true);
    $step = (new CalibrationEngine(trainingConfig()))->decide(
        $in['attempt_no'], $in['weight_kg'], $in['step_kg'], $in['min_kg'],
        $flag ? null : Reserve::from($in['answer']), $in['completed_reps'],
        $flag ? Discomfort::from($in['answer']) : Discomfort::None,
    );
    $e = $c['expected'];

    expect($step->done)->toBe($e['done'])->and($step->reason)->toBe($e['reason']);
    isset($e['next_weight']) && expect($step->nextWeightKg)->toBe((float) $e['next_weight']);
    isset($e['working_weight']) && expect($step->workingWeightKg)->toBe((float) $e['working_weight']);
    isset($e['stopped']) && expect($step->stopped)->toBe($e['stopped']);
})->with('calibration');

it('WeightRounder lulus vector rounding', function (array $c) {
    expect((new WeightRounder)->roundDown($c['input']['weight_kg'], $c['input']['step_kg'], $c['input']['min_kg']))->toBe((float) $c['expected']);
})->with('rounding');

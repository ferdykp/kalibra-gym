<?php

declare(strict_types=1);

use App\Domain\Training\Data\ExerciseState;
use App\Domain\Training\Data\LoggedSet;
use App\Domain\Training\Rules\AdjustmentEngine;
use App\Domain\Training\Rules\ProgressionEngine;

dataset('progression', fn () => collect(vector('progression_cases')['cases'])->mapWithKeys(fn ($c) => [$c['name'] => [$c]])->all());

it('lulus vector progresi + penyesuaian (PRG-xx dan +ADJ)', function (array $c) {
    $config = trainingConfig();
    $sets = array_map(fn ($s) => LoggedSet::fromArray($s), $c['sets']);
    $decision = (new ProgressionEngine($config))->evaluate(ExerciseState::fromArray($c['state']), $sets, $c['phase'], $c['first_after_gap']);
    $decision = (new AdjustmentEngine($config))->apply($decision, $sets, $c['phase']);
    $e = $c['expected'];

    expect($decision->ruleIds)->toBe($e['rule_ids'])->and($decision->reasonCode->value)->toBe($e['reason_code']);
    $s = $decision->state;
    expect($s->weightKg)->toBe((float) $e['state']['weight_kg'])
        ->and($s->targetReps)->toBe($e['state']['target_reps'])
        ->and($s->failStreak)->toBe($e['state']['fail_streak'])
        ->and($s->holdStreak)->toBe($e['state']['hold_streak'])
        ->and($s->stallStreak)->toBe($e['state']['stall_streak'])
        ->and($s->heavyFirstSetStreak)->toBe($e['state']['heavy_first_set_streak']);
})->with('progression');

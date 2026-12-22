<?php

declare(strict_types=1);

use App\Domain\Training\Data\CandidateView;
use App\Domain\Training\Data\ConsistencyWeek;
use App\Domain\Training\Data\ExerciseState;
use App\Domain\Training\Data\Goal;
use App\Domain\Training\Data\LoggedSet;
use App\Domain\Training\Data\MeasureType;
use App\Domain\Training\Data\PlanItem;
use App\Domain\Training\Data\SessionPlan;
use App\Domain\Training\Rules\ConsistencyPolicy;
use App\Domain\Training\Rules\DurationEstimator;
use App\Domain\Training\Rules\ExerciseSelector;
use App\Domain\Training\Rules\GapPolicy;
use App\Domain\Training\Rules\PhaseCalculator;
use App\Domain\Training\Rules\PhaseParameters;
use App\Domain\Training\Rules\PhaseTransition;
use App\Domain\Training\Rules\ProgramShape;
use App\Domain\Training\Rules\ProgressionEngine;
use App\Domain\Training\Rules\SessionSequencer;
use Carbon\CarbonImmutable;

const COMMON = ['leg_press_machine', 'chest_press_machine', 'shoulder_press_machine', 'lat_pulldown', 'seated_row', 'leg_curl_machine', 'leg_extension_machine', 'cable_station', 'back_extension_bench', 'dumbbells', 'adjustable_bench', 'barbell', 'squat_rack', 'bench_press_station', 'pullup_bar', 'treadmill', 'stationary_bike'];

/** @return list<CandidateView> kandidat dari seed-data; exerciseId = indeks + 1 */
function allCandidates(): array
{
    $rows = json_decode((string) file_get_contents(__DIR__.'/../../../database/seed-data/slot_candidates.json'), true);

    return array_map(fn ($r, $i) => new CandidateView($i + 1, $r['slot'], $r['difficulty'], $r['priority'], $r['equipment_required'], MeasureType::from($r['measure_type'])), $rows, array_keys($rows));
}

function refOf(?CandidateView $c): ?string
{
    $rows = json_decode((string) file_get_contents(__DIR__.'/../../../database/seed-data/slot_candidates.json'), true);

    return $c ? $rows[$c->exerciseId - 1]['source_id'] : null;
}

function pick(string $slot, array $owned, array $avoid, int $phase): ?string
{
    $cands = array_values(array_filter(allCandidates(), fn ($c) => $c->slotCode === $slot));
    $avoidIds = array_map(fn ($r) => array_values(array_filter($cands, fn ($c) => refOf($c) === $r))[0]->exerciseId, $avoid);

    return refOf((new ExerciseSelector(trainingConfig()))->select($cands, $owned, $avoidIds, $phase));
}

it('PhaseCalculator: fase, isCounted, rebound', function () {
    $p = new PhaseCalculator(trainingConfig());
    foreach ([[3, 0, 1], [3, 5, 1], [3, 6, 2], [3, 23, 2], [3, 24, 3], [3, 35, 3], [3, 36, 4], [3, 50, 4], [2, 3, 1], [2, 4, 2], [2, 15, 2], [2, 16, 3], [2, 23, 3], [2, 24, 4]] as [$f, $n, $phase]) {
        expect($p->phaseFor($n, $p->boundaries($f)))->toBe($phase, "freq {$f} counted {$n}");
    }
    expect($p->isCounted(13, 7))->toBeTrue()->and($p->isCounted(13, 6))->toBeFalse()->and($p->isCounted(10, 5))->toBeTrue()->and($p->isCounted(0, 0))->toBeFalse();
    expect($p->rebound([6, 24, 36], 10, 2))->toBe([4, 16, 24])
        ->and($p->rebound([6, 24, 36], 20, 2))->toBe([4, 21, 24])
        ->and($p->rebound([4, 16, 24], 10, 3))->toBe([6, 24, 36])
        ->and($p->rebound([6, 24, 36], 30, 2))->toBe([4, 16, 31]);
});

it('SessionSequencer bergantian A/B', function () {
    $s = new SessionSequencer;
    expect([$s->typeFor(1), $s->typeFor(2), $s->typeFor(3), $s->typeFor(36)])->toBe(['A', 'B', 'A', 'B']);
});

it('ExerciseSelector (08 §5.3)', function () {
    $without = fn (string ...$x) => array_values(array_diff(COMMON, $x));
    expect(pick('A1', COMMON, [], 1))->toBe('Leg_Press')
        ->and(pick('A1', $without('leg_press_machine'), [], 1))->toBe('Bodyweight_Squat')
        ->and(pick('A1', $without('leg_press_machine'), [], 2))->toBe('Goblet_Squat')
        ->and(pick('A1', COMMON, ['Leg_Press'], 1))->toBe('Bodyweight_Squat')
        ->and(pick('A1', COMMON, [], 3))->toBe('Leg_Press')
        ->and(pick('A2', ['dumbbells', 'adjustable_bench'], [], 1))->toBe('Incline_Push-Up')
        ->and(pick('A1', ['kettlebells'], [], 2))->toBe('Goblet_Squat')
        ->and(pick('B2', ['cable_station', 'adjustable_bench'], [], 1))->toBe('Seated_Cable_Shoulder_Press')
        ->and(pick('B2', ['cable_station'], [], 1))->toBeNull()
        ->and(pick('B1', $without('back_extension_bench'), [], 1))->toBeNull();
});

it('ProgramShape menolak program tanpa alat memadai (hanya treadmill)', function () {
    $sel = new ExerciseSelector(trainingConfig());
    $bySlot = [];
    foreach (allCandidates() as $c) {
        $bySlot[$c->slotCode][] = $c;
    }
    $chosen = [];
    foreach (['A1', 'A2', 'A3', 'A4', 'A5', 'B1', 'B2', 'B3', 'B4', 'B5'] as $slot) {
        $chosen[$slot] = $sel->select($bySlot[$slot], ['treadmill'], [], 1);
    }
    $r = (new ProgramShape)->validate($chosen, $bySlot);
    expect($r->ok)->toBeFalse()->and($r->error)->toBe('insufficient_equipment')->and($r->suggestedEquipment)->not->toBeEmpty();

    $full = [];
    foreach (['A1', 'A2', 'A3', 'A4', 'A5', 'B1', 'B2', 'B3', 'B4', 'B5'] as $slot) {
        $full[$slot] = $sel->select($bySlot[$slot], COMMON, [], 1);
    }
    expect((new ProgramShape)->validate($full)->ok)->toBeTrue();
});

it('PhaseParameters (08 §5.4)', function () {
    $p = new PhaseParameters(trainingConfig());
    $row = fn ($x) => [$x->sets, $x->repMin, $x->repMax, $x->restSeconds, $x->warmupSets, $x->cardioMinutes];
    expect($row($p->for(1, 'A1', MeasureType::WeightReps, Goal::Muscle)))->toBe([2, 10, 12, 90, 0, 0])
        ->and($row($p->for(1, 'A4', MeasureType::BodyweightReps, Goal::FatLoss)))->toBe([2, 10, 20, 60, 0, 10])
        ->and($row($p->for(2, 'A1', MeasureType::WeightReps, Goal::Muscle)))->toBe([3, 8, 12, 90, 1, 0])
        ->and($row($p->for(2, 'A6', MeasureType::WeightReps, Goal::General)))->toBe([2, 8, 12, 60, 0, 15])
        ->and($row($p->for(3, 'B1', MeasureType::WeightReps, Goal::Strength)))->toBe([3, 6, 10, 120, 1, 0])
        ->and($row($p->for(3, 'B4', MeasureType::WeightReps, Goal::Strength)))->toBe([3, 8, 12, 90, 0, 0])
        ->and($row($p->for(3, 'A5', MeasureType::Time, Goal::Muscle)))->toBe([2, 20, 45, 90, 0, 0])
        ->and($row($p->for(2, 'A4', MeasureType::BodyweightReps, Goal::Recomposition)))->toBe([2, 10, 20, 60, 0, 10]);
});

it('DurationEstimator (08 §5.5)', function () {
    $d = new DurationEstimator(trainingConfig());
    $a1 = fn (int $cardio) => new SessionPlan([new PlanItem(1, 2, 90), new PlanItem(2, 2, 90), new PlanItem(3, 2, 90), new PlanItem(4, 2, 60), new PlanItem(5, 2, 60)], $cardio);
    expect($d->estimate($a1(0)))->toBe(2010)->and($d->estimate($a1(10)))->toBe(2610);
    expect($d->fit($a1(10), 3600)->estimatedSeconds)->toBe(2610);

    $r = $d->fit($a1(10), 1800);
    expect($r->estimatedSeconds)->toBe(1635)->and($r->fits)->toBeTrue();

    $a2 = new SessionPlan([new PlanItem(1, 3, 90, 1), new PlanItem(2, 3, 90), new PlanItem(3, 3, 90), new PlanItem(4, 2, 60), new PlanItem(5, 2, 60), new PlanItem(6, 2, 60)]);
    expect($d->estimate($a2))->toBe(2745)->and($d->fit($a2, 3600)->estimatedSeconds)->toBe(2745);
    $r = $d->fit($a2, 1800);
    expect($r->estimatedSeconds)->toBe(2100)->and($r->fits)->toBeFalse()->and((int) round($r->estimatedSeconds / 60))->toBe(35);
});

it('GapPolicy (08 §5.6)', function () {
    $g = new GapPolicy(trainingConfig());
    $last = CarbonImmutable::parse('2026-12-01 20:00', 'Asia/Jakarta');
    $mk = fn (float $w, float $step, float $min) => ExerciseState::fromArray(['weight_kg' => $w, 'step_kg' => $step, 'min_kg' => $min, 'rep_min' => 8, 'rep_max' => 12, 'target_reps' => [10, 10, 10]]);
    foreach ([['2026-12-10', 'none', 25, 42.5], ['2026-12-11', 'small', 20, 40], ['2026-12-21', 'small', 20, 40], ['2026-12-22', 'large', 20, 32.5]] as [$day, $policy, $w, $bar]) {
        $today = CarbonImmutable::parse("{$day} 07:00", 'Asia/Jakarta');
        $r = $g->apply($mk(25, 5, 5), $last, $today);
        $b = $g->apply($mk(42.5, 2.5, 20), $last, $today);
        expect($r->policy)->toBe($policy)->and($r->state->weightKg)->toBe((float) $w)->and($b->state->weightKg)->toBe((float) $bar);
        expect($r->state->targetReps)->toBe($policy === 'large' ? [8, 8, 8] : [10, 10, 10])->and($r->usePhase1Params)->toBe($policy === 'large');
    }
    expect($g->apply($mk(25, 5, 5), null, CarbonImmutable::now())->policy)->toBe('none');
});

it('ConsistencyPolicy (08 §5.7)', function () {
    $p = new ConsistencyPolicy(trainingConfig());
    $today = CarbonImmutable::parse('2026-12-22', 'Asia/Jakarta');
    $w = fn (int $counted, bool $full = true) => new ConsistencyWeek($today->subWeek(), 3, $counted, $full);
    expect($p->shouldOffer([$w(1), $w(1)], null, $today))->toBeTrue()
        ->and($p->shouldOffer([$w(2), $w(1)], null, $today))->toBeFalse()
        ->and($p->shouldOffer([$w(1), $w(1)], CarbonImmutable::parse('2026-12-15'), $today))->toBeFalse()
        ->and($p->shouldOffer([$w(0, false), $w(1)], null, $today))->toBeFalse();
    expect($p->proposal(2)->payload)->toBe(['shorter_duration' => true])->and($p->proposal(3)->payload)->toBe(['from' => 3, 'to' => 2]);
});

it('PhaseTransition: retarget dan upgrade (08 §5.8)', function () {
    $cfg = trainingConfig();
    $t = new PhaseTransition(new ExerciseSelector($cfg));
    $params = new PhaseParameters($cfg);
    $state = fn (array $targets, int $min, int $max) => ExerciseState::fromArray(['weight_kg' => 25, 'step_kg' => 5, 'min_kg' => 5, 'rep_min' => $min, 'rep_max' => $max, 'target_reps' => $targets]);

    expect($t->retarget($state([12, 12], 10, 12), $params->for(2, 'A1', MeasureType::WeightReps, Goal::Muscle))->targetReps)->toBe([12, 12, 12])
        ->and($t->retarget($state([11, 10], 10, 12), $params->for(2, 'A1', MeasureType::WeightReps, Goal::Muscle))->targetReps)->toBe([11, 10, 10])
        ->and($t->retarget($state([12, 11, 10], 8, 12), $params->for(3, 'A1', MeasureType::WeightReps, Goal::Strength))->targetReps)->toBe([10, 10, 10]);

    $cands = allCandidates();
    $by = fn (string $ref) => array_values(array_filter($cands, fn ($c) => refOf($c) === $ref))[0];
    $assign = ['A1' => $by('Leg_Press'), 'A2' => $by('Leverage_Chest_Press'), 'B1' => $by('Hyperextensions_Back_Extensions'), 'B2' => $by('Machine_Shoulder_Military_Press')];
    $offers = $t->upgradeOffers($assign, $cands, COMMON, [], 2);
    expect($offers)->toHaveCount(2)
        ->and(refOf($by('Goblet_Squat')))->toBe('Goblet_Squat')
        ->and($offers[0]->payload['slot'])->toBe('A1')->and($offers[0]->payload['to'])->toBe($by('Goblet_Squat')->exerciseId)
        ->and($offers[1]->payload['slot'])->toBe('B1')->and($offers[1]->payload['to'])->toBe($by('Stiff-Legged_Dumbbell_Deadlift')->exerciseId);

    $noDumbbell = array_values(array_diff(COMMON, ['dumbbells']));
    expect($t->upgradeOffers($assign, $cands, $noDumbbell, [], 2))->toBe([])
        ->and($t->upgradeOffers($assign, $cands, COMMON, [], 4))->toBe([]);
});

it('Bodyweight dan time (PRG-12, PRG-13; 08 §5.9)', function () {
    $e = new ProgressionEngine(trainingConfig());
    $st = fn (MeasureType $m, array $t, int $min, int $max, int $top = 0) => ExerciseState::fromArray(['measure_type' => $m->value, 'rep_min' => $min, 'rep_max' => $max, 'target_reps' => $t, 'top_streak' => $top]);
    $set = fn (int $reps, string $r = '2_3') => LoggedSet::fromArray(['reps' => $reps, 'reserve' => $r]);

    expect($e->evaluate($st(MeasureType::BodyweightReps, [15, 15], 10, 20), [$set(16), $set(15)], 2, false)->state->targetReps)->toBe([17, 16]);

    $d = $e->evaluate($st(MeasureType::BodyweightReps, [20, 20], 10, 20), [$set(20), $set(20)], 2, false);
    expect($d->state->topStreak)->toBe(1)->and($d->state->targetReps)->toBe([20, 20])->and($d->offer)->toBeNull();

    $d = $e->evaluate($st(MeasureType::BodyweightReps, [20, 20], 10, 20, 1), [$set(20), $set(20)], 2, false);
    expect($d->offer?->type)->toBe('bodyweight_upgrade');

    expect($e->evaluate($st(MeasureType::Time, [30, 30], 20, 45), [$set(35), $set(30)], 1, false)->state->targetReps)->toBe([40, 35]);
});

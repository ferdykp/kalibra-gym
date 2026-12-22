<?php

declare(strict_types=1);

use App\Domain\Training\Rules\OneRepMax;
use App\Models\Adjustment;
use App\Models\Equipment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->common = Equipment::where('default_common', true)->pluck('id')->all();
});

function flowOnboard($test, array $extra = []): User
{
    $u = User::factory()->create(['name' => 'Akun Lama']);
    $test->actingAs($u)->post('/disclaimer');
    $test->post('/onboarding', $extra + ['experience' => 'none', 'goal' => 'muscle', 'days' => 3, 'training_days' => [1, 3, 5], 'minutes' => 60, 'equipment' => $test->common])
        ->assertRedirect('/program/summary');

    return $u->fresh();
}

/** Set kerja per exercise program aktif, dikelompokkan per kode slot. */
function setsBySlot(User $u): array
{
    return $u->activeProgram->exercises()->where('status', 'active')->with('slot')->get()->mapWithKeys(fn ($pe) => [$pe->slot->code => $pe->sets])->all();
}

test('onboarding satu pertanyaan per layar: 11 langkah, nama prefilled', function () {
    $u = User::factory()->create(['name' => 'Ferdy Kurnia']);
    $this->actingAs($u)->post('/disclaimer');
    $this->get('/onboarding')->assertOk()->assertSee('total: 11', false)->assertSee('Ferdy Kurnia')->assertSee('What should we call you?')
        ->assertSee('Any areas you want to focus on?')->assertSee('Balanced (full body)');
});

test('nama, jenis kelamin, umur, tinggi, berat tersimpan; berat jadi titik pertama grafik', function () {
    $u = flowOnboard($this, ['name' => '  Ferdy  ', 'sex' => 'male', 'age' => 25, 'height_cm' => 173, 'weight_kg' => 76]);
    expect($u->name)->toBe('Ferdy')
        ->and($u->profile->sex)->toBe('male')
        ->and($u->profile->birth_year)->toBe(now()->year - 25)
        ->and($u->profile->height_cm)->toBe(173)
        ->and($u->bodyWeights()->count())->toBe(1);

    $this->actingAs($u)->get('/program/summary')->assertSee('Ferdy, your program is ready');
    $this->get('/home')->assertOk(); // kalori sekarang bisa dihitung (NUT-02)
});

test('langkah opsional boleh kosong; nilai tidak sah ditolak', function () {
    $u = flowOnboard($this, ['name' => '', 'sex' => '', 'age' => '', 'focus' => []]);
    expect($u->name)->toBe('Akun Lama')->and($u->profile->sex)->toBeNull()->and($u->profile->focus_areas)->toBeNull();

    $v = User::factory()->create();
    $this->actingAs($v)->post('/disclaimer');
    $this->post('/onboarding', ['experience' => 'none', 'goal' => 'muscle', 'days' => 3, 'minutes' => 60, 'equipment' => $this->common, 'sex' => 'x', 'age' => 5, 'focus' => ['chest', 'neck']])
        ->assertSessionHasErrors(['sex', 'age', 'focus.1']);
});

test('FOC-02: area fokus menambah set mulai fase 2; fase 1 tidak berubah', function () {
    $plain = setsBySlot(flowOnboard($this, ['experience' => 'novice']));        // fase 2
    $focused = setsBySlot(flowOnboard($this, ['experience' => 'novice', 'focus' => ['chest', 'legs']]));
    expect(array_sum($focused))->toBeGreaterThan(array_sum($plain));
    foreach ($focused as $code => $sets) {
        expect($sets)->toBeGreaterThanOrEqual($plain[$code] ?? 0)->toBeLessThanOrEqual(5);
    }

    $beginner = setsBySlot(flowOnboard($this, ['focus' => ['chest']]));       // fase 1
    expect($beginner)->toBe(setsBySlot(flowOnboard($this)));
});

test('FOC-03: ganti area fokus di profil menyelaraskan program dan mencatat adjustment', function () {
    $u = flowOnboard($this, ['experience' => 'novice']);
    $before = array_sum(setsBySlot($u));
    $this->actingAs($u)->patch('/profile/focus', ['focus' => ['back', 'arms']])->assertRedirect();
    $u = $u->fresh();
    expect($u->profile->focus_areas)->toBe(['back', 'arms'])
        ->and(array_sum(setsBySlot($u)))->toBeGreaterThan($before)
        ->and(Adjustment::where('rule_id', 'FOC-03')->count())->toBe(1);

    $this->patch('/profile/focus', ['focus' => ['back', 'arms']]); // sama → tidak dicatat ulang
    expect(Adjustment::where('rule_id', 'FOC-03')->count())->toBe(1);
    $this->patch('/profile/focus', ['focus' => ['a', 'b', 'c', 'd']])->assertSessionHasErrors();
});

test('KNW-01: menengah mengisi beban yang diketahui → beban kerja via Epley, tanpa kalibrasi; pemula tidak melihat formulir', function () {
    expect((string) $this->actingAs(flowOnboard($this))->get('/program/summary')->getContent())->not->toContain('Already know your weights?');

    $u = flowOnboard($this, ['experience' => 'intermediate']);
    $this->actingAs($u)->get('/program/summary')->assertSee('Already know your weights?');
    $pe = $u->activeProgram->exercises()->where('status', 'active')->where('measure_type', 'weight_reps')->whereNull('working_weight_kg')->firstOrFail();
    $other = flowOnboard($this, ['experience' => 'intermediate'])->activeProgram->exercises()->where('measure_type', 'weight_reps')->first();

    $this->actingAs($u)->post('/program/known-weights', ['known' => [
        $pe->id => ['weight' => 60, 'reps' => 5],
        $other->id => ['weight' => 100, 'reps' => 5], // milik pengguna lain → diabaikan
    ]])->assertRedirect('/program/summary')->assertSessionHas('status', 'Working weight set for 1 exercise.');

    $pe->refresh();
    $expected = app(OneRepMax::class)->workingWeight(60, 5, $pe->rep_min, (float) $pe->step_kg, (float) $pe->min_kg);
    expect($pe->working_weight_kg)->toEqual($expected)->and($pe->needsCalibration())->toBeFalse()
        ->and($other->fresh()->working_weight_kg)->toBeNull()
        ->and(Adjustment::where('program_exercise_id', $pe->id)->where('rule_id', 'KNW-01')->exists())->toBeTrue();

    $this->post('/program/known-weights', ['known' => [$pe->id => ['weight' => 999, 'reps' => 5]]])->assertSessionHasErrors();
});

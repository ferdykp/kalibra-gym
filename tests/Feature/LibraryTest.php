<?php

declare(strict_types=1);

use App\Models\Equipment;
use App\Models\User;
use Database\Seeders\BeginnerGuideSeeder;
use Database\Seeders\EquipmentSeeder;
use Database\Seeders\GlossarySeeder;
use Database\Seeders\MovementSlotSeeder;
use Database\Seeders\MuscleSeeder;
use Database\Seeders\SlotCandidateSeeder;

beforeEach(function () {
    $this->seed([EquipmentSeeder::class, MuscleSeeder::class]);
    $this->artisan('gym:import-exercises', ['--images' => 'none'])->assertSuccessful();
    $this->seed([MovementSlotSeeder::class, SlotCandidateSeeder::class, BeginnerGuideSeeder::class, GlossarySeeder::class]);
    $user = User::factory()->create();
    $user->profile()->create(['disclaimer_accepted_at' => now(), 'onboarded_at' => now()]);
    $this->actingAs($user);
});

test('library menampilkan 30 per halaman dengan panduan lebih dulu', function () {
    $r = $this->get('/library')->assertOk();
    $r->assertSeeInOrder(['Beginner guide']);
    expect($r->viewData('exercises')->count())->toBe(30)
        ->and($r->viewData('exercises')->first()->guide_exists)->toBeTruthy();
});

test('pencarian dan filter panduan saja', function () {
    $this->get('/library?q=leg+press')->assertOk()->assertSee('Leg press');
    expect($this->get('/library?guide=1')->viewData('exercises')->total())->toBe(59);
    $this->get('/library?q=zzzzzz')->assertSee('Nothing matches');
});

test('detail berpanduan menandai istilah dan menampilkan atribusi', function () {
    $this->get('/library/leg-press')->assertOk()->assertSee('Purpose')->assertSee('class="term"', false)->assertSee('free-exercise-db');
});

test('detail tanpa panduan menampilkan instruksi Inggris dan catatan', function () {
    $this->get('/library/34-sit-up')->assertOk()->assertSee('No beginner guide for this one yet');
});

test('kamus menampilkan semua istilah', function () {
    $this->get('/library/glossary')->assertOk()->assertSee('Repetition (rep)');
});

test('library butuh login', function () {
    auth()->logout();
    $this->get('/library')->assertRedirect('/login');
});

test('cari dengan nama otot sehari-hari', function () {
    $dada = $this->get('/library?q=pecs')->assertOk()->viewData('exercises');
    expect($dada->total())->toBeGreaterThan(20)->and($dada->getCollection()->pluck('name_en')->implode(' '))->toMatch('/Press|Fly|Push/i');
    expect($this->get('/library?q=butt')->viewData('exercises')->total())->toBeGreaterThan(5);
    $this->get('/library?q=leg+press')->assertSee('Leg press');
});

test('filter "Bisa dengan alatku" hanya menampilkan kategori yang dimiliki', function () {
    $user = auth()->user();
    $user->equipment()->sync(Equipment::whereIn('code', ['dumbbells'])->pluck('id'));
    $cats = $this->get('/library?mine=1')->viewData('exercises')->getCollection()->pluck('equipment_category')->unique()->values()->all();
    expect($cats)->each->toBeIn(['Bodyweight', 'Dumbbell']);
});

<?php

declare(strict_types=1);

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
    $r->assertSeeInOrder(['Panduan Pemula']);
    expect($r->viewData('exercises')->count())->toBe(30)
        ->and($r->viewData('exercises')->first()->guide_exists)->toBeTruthy();
});

test('pencarian dan filter panduan saja', function () {
    $this->get('/library?q=leg+press')->assertOk()->assertSee('Leg press');
    expect($this->get('/library?guide=1')->viewData('exercises')->total())->toBe(10);
    $this->get('/library?q=zzzzzz')->assertSee('Tidak ada yang cocok');
});

test('detail berpanduan menandai istilah dan menampilkan atribusi', function () {
    $this->get('/library/leg-press')->assertOk()->assertSee('Tujuan')->assertSee('class="term"', false)->assertSee('free-exercise-db');
});

test('detail tanpa panduan menampilkan instruksi Inggris dan catatan', function () {
    $this->get('/library/34-sit-up')->assertOk()->assertSee('Panduan berbahasa Indonesia belum tersedia');
});

test('kamus menampilkan semua istilah', function () {
    $this->get('/library/kamus')->assertOk()->assertSee('Repetisi (rep)');
});

test('library butuh login', function () {
    auth()->logout();
    $this->get('/library')->assertRedirect('/login');
});

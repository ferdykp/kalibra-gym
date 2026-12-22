<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\LibraryController;
use App\Http\Controllers\Web\OfferController;
use App\Http\Controllers\Web\OnboardingController;
use App\Http\Controllers\Web\ProfileSettingsController;
use App\Http\Controllers\Web\ProgramController;
use App\Http\Controllers\Web\ProgressController;
use App\Http\Controllers\Web\RoutineController;
use App\Http\Controllers\Web\SessionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/home');
Route::view('offline', 'offline')->name('offline');
// Service worker dilayani dari root supaya scope-nya seluruh aplikasi.
Route::get('sw.js', fn () => response()->file(public_path('build/sw.js'), [
    'Content-Type' => 'application/javascript', 'Service-Worker-Allowed' => '/', 'Cache-Control' => 'no-cache',
]))->name('sw');

Route::middleware(['auth', 'onboarded'])->group(function () {
    Route::get('home', HomeController::class)->name('dashboard');
    Route::get('program', [ProgramController::class, 'index'])->name('program');
    Route::get('program/summary', [ProgramController::class, 'summary'])->name('program.summary');
    Route::post('program/known-weights', [ProgramController::class, 'knownWeights'])->name('program.known-weights');
    Route::get('graduate', [ProgramController::class, 'graduate'])->name('program.graduate');
    Route::post('graduate', [ProgramController::class, 'graduateSeen'])->name('program.graduate.seen');
    Route::post('graduate/level-up', [ProgramController::class, 'levelUp'])->name('program.level-up');
    Route::post('program/phase-seen', [ProgramController::class, 'phaseSeen'])->name('program.phase.seen');
    Route::post('program/exercises/{programExercise}/swap', [ProgramController::class, 'swap'])->name('program.swap');
    Route::post('program/exercises/{programExercise}/step', [ProgramController::class, 'step'])->name('program.step');
    Route::post('program/exercises/{programExercise}/note', [ProgramController::class, 'note'])->name('program.note');
    Route::get('routines', [RoutineController::class, 'index'])->name('routines');
    Route::get('routines/create', [RoutineController::class, 'create'])->name('routines.create');
    Route::post('routines', [RoutineController::class, 'store'])->name('routines.store');
    Route::post('routines/from-program/{type}', [RoutineController::class, 'fromProgram'])->where('type', '[A-C]')->name('routines.from-program');
    Route::get('routines/{routine}/edit', [RoutineController::class, 'edit'])->name('routines.edit');
    Route::put('routines/{routine}', [RoutineController::class, 'update'])->name('routines.update');
    Route::delete('routines/{routine}', [RoutineController::class, 'destroy'])->name('routines.destroy');
    Route::post('routines/{routine}/start', [RoutineController::class, 'start'])->middleware('throttle:session-start')->name('routines.start');
    Route::post('offers/{offer}/respond', [OfferController::class, 'respond'])->name('offers.respond');
    Route::post('session/start', [SessionController::class, 'start'])->middleware('throttle:session-start')->name('session.start');
    Route::get('session/{session}', [SessionController::class, 'show'])->name('session.show');
    Route::get('progress', [ProgressController::class, 'index'])->name('progress');
    Route::post('progress/body-weight', [ProgressController::class, 'bodyWeight'])->name('progress.body-weight');
    Route::get('progress/history', [ProgressController::class, 'history'])->name('progress.history');
    Route::get('progress/session/{session}', [ProgressController::class, 'session'])->name('progress.session');
    Route::get('progress/exercise/{exercise}', [ProgressController::class, 'exercise'])->name('progress.exercise');
});

Route::middleware('auth')->group(function () {
    Route::get('disclaimer', [OnboardingController::class, 'disclaimer'])->name('disclaimer.show');
    Route::post('disclaimer', [OnboardingController::class, 'accept'])->name('disclaimer.accept');
    Route::get('onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
});

Route::middleware(['auth', 'onboarded'])->prefix('library')->name('library')->group(function () {
    Route::get('/', [LibraryController::class, 'index']);
    Route::get('glossary', [LibraryController::class, 'glossary'])->name('.glossary');
    Route::get('{exercise}', [LibraryController::class, 'show'])->name('.show');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileSettingsController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile/goal', [ProfileSettingsController::class, 'goal'])->name('profile.goal');
    Route::patch('/profile/focus', [ProfileSettingsController::class, 'focus'])->name('profile.focus');
    Route::patch('/profile/schedule', [ProfileSettingsController::class, 'schedule'])->name('profile.schedule');
    Route::patch('/profile/equipment', [ProfileSettingsController::class, 'equipment'])->name('profile.equipment');
    Route::post('/profile/equipment/apply', [ProfileSettingsController::class, 'applyEquipment'])->name('profile.equipment.apply');
    Route::patch('/profile/avoid', [ProfileSettingsController::class, 'avoid'])->name('profile.avoid');
    Route::patch('/profile/body', [ProfileSettingsController::class, 'body'])->name('profile.body');
    Route::get('/profile/export', [ProfileSettingsController::class, 'export'])->name('profile.export');
    Route::post('/profile/restart', [ProfileSettingsController::class, 'restart'])->name('profile.restart');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

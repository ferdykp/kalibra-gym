<?php

declare(strict_types=1);

use App\Http\Controllers\Api\SessionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'onboarded'])->group(function () {
    Route::post('sessions', [SessionController::class, 'store'])->middleware('throttle:session-start');
    Route::get('sessions/{session}', [SessionController::class, 'show']);
    Route::post('sessions/{session}/sync', [SessionController::class, 'sync'])->middleware('throttle:sync');
});

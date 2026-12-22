<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Training\Data\TrainingConfig;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TrainingConfig::class, fn () => TrainingConfig::fromArray(config('training')));
    }

    public function boot(): void
    {
        // 06 §9: sync 60/menit per pengguna
        RateLimiter::for('sync', fn (Request $r) => Limit::perMinute(60)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('session-start', fn (Request $r) => Limit::perMinute(10)->by($r->user()?->id ?: $r->ip()));
    }
}

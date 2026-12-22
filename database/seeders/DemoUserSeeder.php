<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Profile\Actions\CompleteOnboarding;
use App\Domain\Profile\Data\OnboardingData;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Pengguna demo (local/staging saja): profil + paket equipment umum + program fase 1. */
final class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment(['production', 'testing'])) {
            return;
        }
        $user = User::firstOrCreate(['email' => 'demo@gympemula.test'], ['name' => 'Demo', 'password' => 'password', 'email_verified_at' => now()]);
        if ($user->profile?->onboarded_at !== null) {
            return;
        }
        $user->profile()->updateOrCreate([], ['disclaimer_accepted_at' => now()]);
        app(CompleteOnboarding::class)->handle($user, new OnboardingData('muscle', 3, 60, Equipment::where('default_common', true)->pluck('id')->all()));
    }
}

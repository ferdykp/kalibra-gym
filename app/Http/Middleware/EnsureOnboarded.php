<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** US-03 + US-02: disclaimer dulu, lalu onboarding. */
final class EnsureOnboarded
{
    public function handle(Request $request, Closure $next): Response
    {
        $profile = $request->user()?->profile;

        if ($profile === null || $profile->disclaimer_accepted_at === null) {
            return redirect()->route('disclaimer.show');
        }
        if ($profile->onboarded_at === null) {
            return redirect()->route('onboarding.show');
        }

        return $next($request);
    }
}

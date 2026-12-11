<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && (Auth::user()->trialHasExpired() || !Auth::user()->is_active)) {
            $trialExpired = Auth::user()->trialHasExpired();
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => $trialExpired
                    ? 'Your 3-day trial has ended. Contact the administrator to restore access.'
                    : 'Your account has been deactivated. Please contact your administrator.',
            ]);
        }

        return $next($request);
    }
}


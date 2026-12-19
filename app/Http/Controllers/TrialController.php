<?php

namespace App\\Http\\Controllers;

use App\\Models\\User;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\Auth;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\RateLimiter;
use Illuminate\\Support\\Str;

class TrialController extends Controller
{
    public function create()
    {
        return view('auth.trial', [
            'trialAvailable' => !User::query()->where('role', 'owner')->exists(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ]);

        $throttleKey = 'trial:' . Str::transliterate(Str::lower($data['email']) . '|' . $request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            return back()->withErrors(['email' => 'Too many trial attempts. Please try again later.'])
                ->withInput($request->except('password', 'password_confirmation'));
        }
        RateLimiter::hit($throttleKey, 3600);

        // Allow seeded staff/demo accounts, but only one owner trial per installation.
        $driver = DB::connection()->getDriverName();
        $lockName = 'jewelerp_first_owner_bootstrap';
        if ($driver === 'pgsql') {
            $lock = DB::selectOne('SELECT pg_try_advisory_lock(hashtextextended(?, 0)) AS acquired', [$lockName]);
        } elseif ($driver === 'mysql') {
            $lock = DB::selectOne('SELECT GET_LOCK(?, 10) AS acquired', [$lockName]);
        } else {
            $lock = (object) ['acquired' => 1];
        }

        if ((int) ($lock->acquired ?? 0) !== 1) {
            return back()->withErrors(['email' => 'Trial registration is temporarily busy. Please try again.'])
                ->withInput($request->except('password', 'password_confirmation'));
        }

        try {
            $user = DB::transaction(function () use ($data) {
                if (User::query()->where('role', 'owner')->exists()) {
                    return null;
                }

                return User::create([
                    'name' => $data['name'],
                    'email' => strtolower($data['email']),
                    'password' => $data['password'],
                    'email_verified_at' => now(),
                    'role' => 'owner',
                    'is_active' => true,
                    'trial_ends_at' => now()->addDays(3),
                ]);
            });
        } finally {
            if ($driver === 'pgsql') {
                DB::select('SELECT pg_advisory_unlock(hashtextextended(?, 0))', [$lockName]);
            } elseif ($driver === 'mysql') {
                DB::selectOne('SELECT RELEASE_LOCK(?) AS released', [$lockName]);
            }
        }

        if (!$user) {
            return redirect()->route('login')->withErrors([
                'email' => 'A trial has already been started for this installation. Please sign in or contact the administrator.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Your 3-day trial is active. It ends on ' . $user->trial_ends_at->format('M j, Y g:i A') . '.');
    }
}

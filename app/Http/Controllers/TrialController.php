<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\TenantProvisioner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TrialController extends Controller
{
    public function create()
    {
        return view('auth.trial');
    }

    public function store(Request $request, TenantProvisioner $provisioner)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'business_name' => ['nullable', 'string', 'max:120'],
            // Login is by email, so email must be unique across ALL workspaces.
            'email' => ['required', 'string', 'email', 'max:190', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ], [
            'email.unique' => 'This email already has a workspace. Please sign in instead.',
        ]);

        $throttleKey = 'trial:' . Str::transliterate(Str::lower($data['email']) . '|' . $request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->withErrors(['email' => 'Too many trial attempts. Please try again later.'])
                ->withInput($request->except('password', 'password_confirmation'));
        }
        RateLimiter::hit($throttleKey, 3600);

        /** @var User $user */
        $user = $provisioner->createTrialWorkspace($data);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with(
            'success',
            'Your private 3-day trial workspace is ready. It ends on ' . $user->tenant->trial_ends_at->format('M j, Y g:i A') . '.'
        );
    }
}
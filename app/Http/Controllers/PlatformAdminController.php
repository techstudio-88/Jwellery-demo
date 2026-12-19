<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class PlatformAdminController extends Controller
{
    public function index(Request $request)
    {
        if (!$this->isAuthenticated($request)) {
            return view('admin.login');
        }

        $users = User::query()->with('tenant')->orderBy('created_at')->get();

        return view('admin.platform', [
            'users' => $users,
            'settings' => Setting::getMany([
                'business_name' => 'JewelERP',
                'tagline' => 'Jewellery Suite',
            ]),
            'activeUsers' => $users->where('is_active', true)->count(),
            'expiringTrials' => Tenant::query()->whereNotNull('trial_ends_at')->where('trial_ends_at', '>', now())->count(),
        ]);
    }

    public function authenticate(Request $request)
    {
        $request->validate(['password' => ['required', 'string', 'max:1024']]);
        $key = 'platform-admin:' . Str::transliterate((string) $request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['password' => 'Too many attempts. Try again in ' . RateLimiter::availableIn($key) . ' seconds.']);
        }

        $hash = (string) config('administrator.password_hash');
        try {
            $passwordMatches = $hash !== '' && Hash::check($request->input('password'), $hash);
        } catch (\Throwable) {
            $passwordMatches = false;
        }

        if (!$passwordMatches) {
            RateLimiter::hit($key, 300);
            return back()->withErrors(['password' => 'The administrator password is incorrect.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('platform_admin_authenticated_at', now()->timestamp);

        return redirect()->route('platform-admin.index');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('platform_admin_authenticated_at');
        $request->session()->regenerateToken();
        $request->session()->regenerate();

        return redirect()->route('platform-admin.index');
    }

    public function updateBranding(Request $request)
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:200'],
        ]);

        $timestamp = now();
        $rows = [];
        foreach ($data as $key => $value) {
            $rows[] = [
                'key' => $key,
                'value' => $value ?? '',
                'group' => 'general',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }
        Setting::upsert($rows, ['key'], ['value', 'group', 'updated_at']);

        return back()->with('status', 'App identity and currency preferences saved.');
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
            'trial_ends_at' => ['nullable', 'date'],
            'clear_trial_expiry' => ['nullable', 'boolean'],
        ]);

        $updates = ['is_active' => $data['is_active']];
        if ($request->boolean('clear_trial_expiry')) {
            $updates['trial_ends_at'] = null;
        } elseif ($request->filled('trial_ends_at')) {
            $updates['trial_ends_at'] = $data['trial_ends_at'];
        }
        $user->update($updates);

        if ($user->tenant_id && ($request->boolean('clear_trial_expiry') || $request->filled('trial_ends_at'))) {
            $trialEndsAt = $request->boolean('clear_trial_expiry') ? null : $data['trial_ends_at'];
            Tenant::whereKey($user->tenant_id)->update([
                'trial_ends_at' => $trialEndsAt,
                'status' => $trialEndsAt === null ? 'active' : (\Illuminate\Support\Carbon::parse($trialEndsAt)->isFuture() ? 'trial' : 'expired'),
            ]);
            $user->forceFill(['trial_ends_at' => $trialEndsAt])->save();
        }

        return back()->with('status', 'Account access updated for ' . $user->email . '.');
    }

    private function isAuthenticated(Request $request): bool
    {
        $authenticatedAt = (int) $request->session()->get('platform_admin_authenticated_at', 0);

        if ($authenticatedAt === 0 || now()->timestamp - $authenticatedAt > 7200) {
            $request->session()->forget('platform_admin_authenticated_at');
            return false;
        }

        return true;
    }
}

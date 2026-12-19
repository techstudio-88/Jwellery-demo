<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Platform administration — JewelERP</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <header class="bg-slate-950 text-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-5 flex items-center justify-between gap-4">
            <div><p class="text-xs uppercase tracking-widest text-amber-300">JewelERP · Platform</p><h1 class="text-xl sm:text-2xl font-bold mt-1">Administrator console</h1></div>
            <form method="POST" action="{{ route('platform-admin.logout') }}">@csrf<button class="text-sm text-slate-200 hover:text-white border border-slate-600 rounded-lg px-3 py-2">Sign out</button></form>
        </div>
    </header>
    <main class="max-w-6xl mx-auto px-4 sm:px-6 py-7 space-y-6">
        @if(session('status'))<div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg text-sm">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-lg text-sm">{{ $errors->first() }}</div>@endif

        <section class="grid grid-cols-1 sm:grid-cols-3 gap-4" aria-label="Platform overview">
            <div class="bg-white rounded-xl border border-slate-200 p-5"><p class="text-xs uppercase text-slate-500 font-semibold">Accounts</p><p class="text-3xl font-bold mt-2">{{ $users->count() }}</p></div>
            <div class="bg-white rounded-xl border border-slate-200 p-5"><p class="text-xs uppercase text-slate-500 font-semibold">Active accounts</p><p class="text-3xl font-bold mt-2">{{ $activeUsers }}</p></div>
            <div class="bg-white rounded-xl border border-slate-200 p-5"><p class="text-xs uppercase text-slate-500 font-semibold">Current trials</p><p class="text-3xl font-bold mt-2">{{ $expiringTrials }}</p></div>
        </section>

        <section class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6">
            <div class="mb-5"><h2 class="font-bold text-lg">App identity & branding</h2><p class="text-sm text-slate-500 mt-1">The business name and tagline appear throughout the workspace and on the public landing page.</p></div>
            <form method="POST" action="{{ route('platform-admin.branding') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                @csrf
                <label class="text-xs font-semibold text-slate-600">Business / app name
                    <input name="business_name" maxlength="120" required value="{{ old('business_name', $settings['business_name']) }}" class="mt-1 w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-normal">
                </label>
                <label class="text-xs font-semibold text-slate-600">Tagline
                    <input name="tagline" maxlength="200" value="{{ old('tagline', $settings['tagline']) }}" class="mt-1 w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-normal">
                </label>
                <div class="md:col-span-2"><button class="bg-amber-600 hover:bg-amber-700 text-white font-semibold px-5 py-2.5 rounded-lg text-sm">Save app identity</button></div>
            </form>
        </section>

        <section class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100"><h2 class="font-bold text-lg">Account access & trials</h2><p class="text-sm text-slate-500 mt-1">Set a future date to extend a trial; set a past date to end it. Choose “Grant ongoing access” to remove expiry.</p></div>
            @if($users->isEmpty())
                <p class="p-6 text-sm text-slate-500">No accounts have been created yet.</p>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($users as $user)
                        <form method="POST" action="{{ route('platform-admin.accounts.update', $user) }}" class="p-5 sm:p-6 grid grid-cols-1 lg:grid-cols-[1fr_13rem_11rem_auto] gap-4 items-end">
                            @csrf
                            <div class="min-w-0">
                                <p class="font-semibold truncate">{{ $user->name }} <span class="font-normal text-slate-500">· {{ $user->email }}</span></p>
                                <p class="text-xs text-slate-500 mt-1">{{ ucfirst($user->role ?? 'user') }} · Joined {{ $user->created_at?->format('M j, Y') ?? '—' }}</p>
                                @php($trialEndsAt = $user->tenant_id ? $user->tenant?->trial_ends_at : $user->trial_ends_at)
                                @if($trialEndsAt)
                                    <p class="text-xs mt-1 {{ $user->trialHasExpired() ? 'text-rose-700' : 'text-amber-700' }}">Workspace trial {{ $user->trialHasExpired() ? 'ended' : 'ends' }} {{ $trialEndsAt->format('M j, Y g:i A') }}</p>
                                @else
                                    <p class="text-xs text-slate-500 mt-1">No trial expiry set</p>
                                @endif
                            </div>
                            <div class="text-xs font-semibold text-slate-600">Trial expiry
                                <input type="datetime-local" name="trial_ends_at" value="{{ $trialEndsAt?->format('Y-m-d\\TH:i') }}" class="mt-1 w-full border border-slate-300 rounded-lg px-2 py-2 text-xs font-normal">
                                <label class="mt-2 flex items-center gap-2 font-normal"><input type="checkbox" name="clear_trial_expiry" value="1" class="rounded border-slate-300"> Grant ongoing access</label>
                            </div>
                            <label class="text-xs font-semibold text-slate-600">Account status
                                <select name="is_active" class="mt-1 w-full border border-slate-300 rounded-lg px-2 py-2 text-sm font-normal">
                                    <option value="1" {{ $user->is_active ? 'selected' : '' }}>Active</option>
                                    <option value="0" {{ !$user->is_active ? 'selected' : '' }}>Inactive</option>
                                </select>
                            </label>
                            <button class="bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold px-4 py-2 rounded-lg">Update</button>
                        </form>
                    @endforeach
                </div>
            @endif
        </section>
        <p class="text-center text-xs text-slate-500">This console is independently password-protected and times out after two hours.</p>
    </main>
</body>
</html>

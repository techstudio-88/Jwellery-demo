<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Start your 3-day trial — {{ $businessName ?? 'JewelERP' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 flex items-center justify-center p-4">
<div class="w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden">
    <div class="bg-gradient-to-r from-slate-900 to-slate-800 p-6 text-center border-b border-amber-500/30">
        <div class="inline-flex w-12 h-12 rounded-xl bg-gradient-to-br from-amber-400 to-yellow-600 items-center justify-center text-slate-950 font-bold text-2xl mb-2">✦</div>
        <h1 class="text-xl font-bold text-white">Start your 3-day trial</h1>
        <p class="text-xs text-amber-300/90 mt-1">Your own private workspace. No payment details required.</p>
    </div>
    <div class="p-6">
        @if($errors->any())
            <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-700 text-sm px-3 py-2 rounded-lg">{{ $errors->first() }}</div>
        @endif
        <form action="{{ route('trial.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="business_name" class="block text-xs font-semibold text-slate-600 uppercase mb-1">Business name <span class="normal-case font-normal text-slate-400">(optional)</span></label>
                <input id="business_name" type="text" name="business_name" value="{{ old('business_name') }}" maxlength="120" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
            </div>
            <div>
                <label for="name" class="block text-xs font-semibold text-slate-600 uppercase mb-1">Your name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name" maxlength="120" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
            </div>
            <div>
                <label for="email" class="block text-xs font-semibold text-slate-600 uppercase mb-1">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" maxlength="190" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
            </div>
            <div>
                <label for="password" class="block text-xs font-semibold text-slate-600 uppercase mb-1">Password</label>
                <input id="password" type="password" name="password" required minlength="10" autocomplete="new-password" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                <p class="mt-1 text-xs text-slate-500">Use at least 10 characters.</p>
            </div>
            <div>
                <label for="password_confirmation" class="block text-xs font-semibold text-slate-600 uppercase mb-1">Confirm password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
            </div>
            <button type="submit" class="w-full bg-amber-600 hover:bg-amber-700 text-white font-semibold py-2.5 rounded-lg text-sm transition">Start 3-day trial</button>
        </form>
        <p class="mt-5 text-center text-sm text-slate-600">Already have an account? <a class="font-semibold text-amber-700" href="{{ route('login') }}">Sign in</a></p>
    </div>
</div>
</body>
</html>
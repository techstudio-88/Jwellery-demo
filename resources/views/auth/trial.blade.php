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
        <p class="text-xs text-amber-300/90 mt-1">Full access for three days. No payment details required.</p>
    </div>
    <div class="p-6">
        @if($errors->any())
            <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-700 text-sm px-3 py-2 rounded-lg">{{ $errors->first() }}</div>
        @endif
        <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4">
            <p class="text-sm font-semibold text-amber-950">Shared demo account</p>
            <p class="mt-1 text-xs text-amber-900">The 3-day trial slot is already assigned to this shared demo workspace. Sign in below to explore the software.</p>
            <div class="mt-3 rounded-lg bg-white p-3 text-sm text-slate-800">
                <p><span class="font-semibold">Email:</span> demo@jewelerp.demo</p>
                <p class="mt-1"><span class="font-semibold">Password:</span> JewelDemo@2026</p>
            </div>
            <p class="mt-2 text-xs text-amber-900">Please use sample data only. Other visitors share this workspace, so changes may be visible to them.</p>
            <a href="{{ route('login') }}" class="mt-4 block w-full rounded-lg bg-amber-600 px-4 py-2.5 text-center text-sm font-semibold text-white transition hover:bg-amber-700">Sign in to demo</a>
        </div>
        <p class="mt-5 text-center text-sm text-slate-600">Already have an account? <a class="font-semibold text-amber-700" href="{{ route('login') }}">Sign in</a></p>
    </div>
</div>
</body>
</html>

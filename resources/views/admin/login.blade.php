<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Platform administrator</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 flex items-center justify-center p-4">
    <main class="w-full max-w-md bg-white rounded-2xl shadow-2xl p-7">
        <div class="text-center mb-6">
            <div class="inline-flex w-12 h-12 rounded-xl bg-amber-100 items-center justify-center text-amber-800 text-2xl mb-3">✦</div>
            <h1 class="text-xl font-bold text-slate-900">Platform administration</h1>
            <p class="text-sm text-slate-500 mt-1">Restricted access · password required</p>
        </div>
        @if($errors->any())
            <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-700 text-sm px-3 py-2 rounded-lg">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('platform-admin.authenticate') }}" class="space-y-4">
            @csrf
            <label for="password" class="block text-xs font-semibold text-slate-600 uppercase">Administrator password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" autofocus class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
            <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-semibold py-2.5 rounded-lg text-sm">Continue</button>
        </form>
        <a href="{{ route('home') }}" class="block text-center text-xs text-slate-500 hover:text-slate-800 mt-5">Return to JewelERP</a>
    </main>
</body>
</html>

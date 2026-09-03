<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'LifeCare HMIS') }} - Access Portal</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />

    <style>[x-cloak] { display: none !important; }</style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-slate-950 text-slate-100 min-h-screen flex flex-col justify-center items-center px-4 py-8 selection:bg-blue-600 selection:text-white">

    <div class="mb-6 text-center">
        <a href="/" class="inline-flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center text-white text-xl shadow-lg shadow-blue-500/20">
                🏥
            </div>
            <div class="text-left">
                <span class="block font-black text-lg text-white leading-tight tracking-tight">LifeCare HMIS</span>
                <span class="block text-[10px] font-bold text-blue-400 uppercase tracking-widest">Clinical & Operations Portal</span>
            </div>
        </a>
    </div>

    <div class="w-full max-w-md bg-slate-900 border border-slate-800/80 rounded-2xl p-6 sm:p-8 shadow-2xl shadow-black/50">
        {{ $slot }}
    </div>

    <p class="mt-6 text-center text-xs text-slate-500 flex items-center gap-1.5">
        <span>🔒</span> Authorized clinical and administrative personnel only
    </p>

</body>
</html>

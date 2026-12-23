<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'LifeCare HMIS') }} — Access Portal</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-slate-950 text-slate-100 min-h-screen flex flex-col justify-center items-center px-4 py-10 relative overflow-x-hidden selection:bg-blue-600 selection:text-white">

    <div class="fixed inset-0 bg-[radial-gradient(ellipse_at_top,_rgba(37,99,235,0.18),_transparent_55%),radial-gradient(ellipse_at_bottom_right,_rgba(13,148,136,0.14),_transparent_50%)] pointer-events-none" aria-hidden="true"></div>

    <main class="relative z-10 w-full max-w-md flex flex-col items-center">
        <div class="mb-6 text-center">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-3 focus-visible:rounded-xl">
                <x-application-logo class="w-11 h-11 shadow-lg shadow-blue-500/20" />
                <div class="text-left">
                    <span class="block font-black text-xl text-white leading-tight tracking-tight">LifeCare HMIS</span>
                    <span class="block text-[11px] font-semibold text-teal-400 uppercase tracking-widest">Clinical &amp; Operations Portal</span>
                </div>
            </a>
        </div>

        <div class="w-full bg-slate-900/95 backdrop-blur border border-slate-700/80 rounded-2xl p-6 sm:p-8 shadow-2xl shadow-black/50">
            {{ $slot }}
        </div>

        <div class="mt-6 flex flex-col items-center gap-2 text-center text-xs text-slate-400">
            <a href="{{ route('home') }}" class="text-slate-300 hover:text-white font-semibold transition">
                &larr; Back to platform overview
            </a>
            <p class="flex items-center gap-1.5 text-slate-500">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
                <span>Encrypted clinical access &bull; Authorized users only</span>
            </p>
        </div>
    </main>

</body>
</html>

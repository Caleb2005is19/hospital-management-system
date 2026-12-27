<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'LifeCare HMIS') }} — Access Portal</title>

    <script>
        (function () {
            try {
                var stored = localStorage.getItem('lifecare-theme');
                var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (stored === 'dark' || (!stored && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased min-h-screen bg-[#F5F8FC] dark:bg-[#0B1220] text-slate-900 dark:text-slate-100 flex flex-col justify-center items-center px-4 py-10 relative selection:bg-[#1976D2] selection:text-white" x-data>

    <!-- Theme Toggle Top-Right -->
    <div class="fixed top-4 right-4 z-20">
        <x-theme-toggle />
    </div>

    <main class="relative z-10 w-full max-w-md flex flex-col items-center">
        <div class="mb-6 text-center">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-3 focus-visible:rounded-xl">
                <x-application-logo class="w-11 h-11 shadow-sm" />
                <div class="text-left">
                    <span class="block font-extrabold text-xl text-slate-900 dark:text-white leading-tight tracking-tight">LifeCare HMIS</span>
                    <span class="block text-[11px] font-semibold text-[#009688] dark:text-[#26C6DA] uppercase tracking-widest">Clinical &amp; Operations Portal</span>
                </div>
            </a>
        </div>

        <div class="w-full hms-card p-6 sm:p-8">
            {{ $slot }}
        </div>

        <div class="mt-6 flex flex-col items-center gap-2 text-center text-xs text-slate-500 dark:text-slate-400">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1 text-slate-600 dark:text-slate-300 hover:text-[#1976D2] dark:hover:text-[#26C6DA] font-semibold transition">
                <x-icon name="arrow-left" class="w-3.5 h-3.5" />
                Back to platform overview
            </a>
            <p class="flex items-center gap-1.5">
                <x-icon name="lock" class="w-3.5 h-3.5" />
                <span>Encrypted clinical access &bull; Authorized users only</span>
            </p>
        </div>
    </main>

</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ isset($title) ? $title . ' — ' : '' }}{{ config('app.name', 'LifeCare HMIS') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 min-h-screen flex flex-col">

    <!-- Skip to main content (Accessibility) -->
    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2 focus:rounded-lg focus:bg-blue-600 focus:text-white focus:text-sm focus:font-bold focus:shadow-lg">
        Skip to main content
    </a>

    <!-- Role-Aware Global Navigation -->
    @include('layouts.navigation')

    <!-- Optional Page Header Slot -->
    @isset($header)
        <header class="bg-white dark:bg-slate-900 border-b border-slate-200/80 dark:border-slate-800 no-print">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5">
                {{ $header }}
            </div>
        </header>
    @endisset

    <!-- Main Workspace Content -->
    <main id="main-content" class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @isset($slot)
            {{ $slot }}
        @else
            @yield('content')
        @endisset
    </main>

    <!-- Subtle Accessible Footer -->
    <footer class="border-t border-slate-200/80 dark:border-slate-800 bg-white/60 dark:bg-slate-950/60 mt-auto no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
            <p class="flex items-center gap-2">
                <span class="inline-block w-2 h-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                <span><strong class="text-slate-700 dark:text-slate-300">LifeCare HMIS</strong> &bull; Integrated Clinical & Revenue Platform</span>
            </p>
            <div class="flex items-center gap-4">
                @auth
                    @if(Auth::user()->hasAnyRole(['admin', 'doctor', 'nurse', 'receptionist', 'lab_tech', 'pharmacist']))
                        <a href="{{ url('/manual') }}" class="hover:text-blue-600 dark:hover:text-blue-400 font-medium transition">
                            Operations Manual
                        </a>
                    @endif
                    <a href="{{ route('profile.edit') }}" class="hover:text-blue-600 dark:hover:text-blue-400 font-medium transition">
                        Account Settings
                    </a>
                @endauth
                <span class="text-slate-400">v2.4</span>
            </div>
        </div>
    </footer>

</body>
</html>

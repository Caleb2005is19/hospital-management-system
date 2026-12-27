<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ isset($title) ? $title . ' — ' : '' }}{{ config('app.name', 'LifeCare HMIS') }}</title>

    <!-- Zero-flash Theme Init -->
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

    <!-- Inter Typography -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

    <!-- Scripts & Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased min-h-screen bg-[#F5F8FC] dark:bg-[#0B1220] text-slate-900 dark:text-slate-100" x-data>

    <!-- Skip Link (Accessibility) -->
    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2 focus:rounded-xl focus:bg-[#1976D2] focus:text-white focus:text-sm focus:font-bold focus:shadow-lg">
        Skip to main content
    </a>

    <div class="min-h-screen flex">
        <!-- Collapsible Role-Aware Sidebar -->
        @include('layouts.sidebar')

        <!-- Main Column -->
        <div class="flex-1 flex flex-col min-w-0">

            <!-- Slim Top Utility Bar -->
            <header class="sticky top-0 z-30 h-16 bg-white/90 dark:bg-[#0F172A]/90 backdrop-blur border-b border-slate-200/90 dark:border-[#24324B] px-4 sm:px-6 flex items-center justify-between gap-4 no-print">
                <div class="flex items-center gap-2.5 min-w-0">
                    <!-- Mobile Menu Toggle -->
                    <button type="button"
                            @click="$store.sidebar.openMobile()"
                            aria-label="Open navigation menu"
                            class="lg:hidden p-2 rounded-xl border border-slate-200 dark:border-[#24324B] bg-white dark:bg-[#17233B] text-slate-600 dark:text-slate-300 hover:bg-slate-50 transition">
                        <x-icon name="menu" class="w-5 h-5" />
                    </button>

                    <!-- Desktop Sidebar Collapse Toggle -->
                    <button type="button"
                            @click="$store.sidebar.toggleCollapse()"
                            :aria-label="$store.sidebar.collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                            :title="$store.sidebar.collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                            class="hidden lg:inline-flex p-2 rounded-xl border border-slate-200 dark:border-[#24324B] bg-white dark:bg-[#17233B] text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1E2E4A] hover:text-[#1976D2] dark:hover:text-[#26C6DA] transition">
                        <x-icon name="panel-left-close" class="w-4 h-4" x-show="!$store.sidebar.collapsed" />
                        <x-icon name="panel-left-open" class="w-4 h-4" x-show="$store.sidebar.collapsed" x-cloak />
                    </button>

                    <div class="hidden sm:flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                        <span class="font-semibold text-slate-800 dark:text-slate-200">LifeCare Hospital</span>
                        <span aria-hidden="true" class="text-slate-300 dark:text-slate-600">/</span>
                        <span class="truncate">{{ now()->format('D, d M Y') }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <span class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#E8F5E9] dark:bg-emerald-950/50 text-[#2E7D32] dark:text-emerald-300 border border-[#C8E6C9] dark:border-emerald-800/70">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#2E7D32] dark:bg-emerald-400" aria-hidden="true"></span>
                        Systems Operational
                    </span>

                    <!-- Light / Dark Theme Toggle -->
                    <x-theme-toggle />

                    @auth
                        <a href="{{ route('profile.edit') }}"
                           title="Account Settings"
                           class="hidden sm:inline-flex items-center gap-2 pl-1.5 pr-3 py-1 rounded-xl border border-slate-200 dark:border-[#24324B] bg-white dark:bg-[#17233B] hover:bg-slate-50 dark:hover:bg-[#1E2E4A] transition text-xs font-semibold text-slate-700 dark:text-slate-200">
                            <span class="w-6 h-6 rounded-lg bg-[#1976D2] text-white text-[10px] font-bold flex items-center justify-center" aria-hidden="true">
                                {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                            </span>
                            <span class="max-w-[120px] truncate">{{ Auth::user()->name }}</span>
                        </a>
                    @endauth
                </div>
            </header>

            <!-- Page Heading Slot -->
            @isset($header)
                <div class="bg-white/60 dark:bg-[#111B2E]/50 border-b border-slate-200/70 dark:border-[#24324B] px-4 sm:px-6 lg:px-8 py-5 no-print">
                    <div class="max-w-[1440px] mx-auto">
                        {{ $header }}
                    </div>
                </div>
            @endisset

            <!-- Main Workspace Content -->
            <main id="main-content" class="flex-1 w-full max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6">
                @isset($slot)
                    {{ $slot }}
                @else
                    @yield('content')
                @endisset
            </main>

            <!-- Minimal Footer -->
            <footer class="border-t border-slate-200/70 dark:border-[#24324B] px-4 sm:px-6 lg:px-8 py-4 mt-auto no-print">
                <div class="max-w-[1440px] mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                    <p><strong class="text-slate-700 dark:text-slate-300">LifeCare HMIS</strong> &bull; Integrated Clinical Operations &amp; Revenue Integrity</p>
                    <div class="flex items-center gap-4">
                        @auth
                            <a href="{{ route('profile.edit') }}" class="hover:text-[#1976D2] dark:hover:text-[#26C6DA] transition">Account Settings</a>
                        @endauth
                        <span>v2.5</span>
                    </div>
                </div>
            </footer>
        </div>
    </div>

</body>
</html>

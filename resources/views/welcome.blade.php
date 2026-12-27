<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>LifeCare HMIS — Unified Hospital Management Platform</title>
    <meta name="description" content="Connect reception, triage, doctors, lab, pharmacy, wards, billing, and revenue protection in one modern role-based hospital management platform.">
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
<body class="font-sans antialiased bg-[#F5F8FC] dark:bg-[#0B1220] text-slate-900 dark:text-slate-100" x-data>

    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:rounded-xl focus:bg-[#1976D2] focus:text-white focus:text-sm focus:font-bold">
        Skip to content
    </a>

    <!-- Header -->
    <header class="sticky top-0 z-40 bg-white/90 dark:bg-[#0F172A]/90 backdrop-blur border-b border-slate-200 dark:border-[#24324B]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
                <x-application-logo class="w-9 h-9" />
                <div>
                    <span class="block font-extrabold text-sm text-slate-900 dark:text-white tracking-tight leading-none">LifeCare HMIS</span>
                    <span class="block text-[10px] font-semibold text-[#009688] dark:text-[#26C6DA] uppercase tracking-widest mt-0.5 leading-none">Enterprise Suite</span>
                </div>
            </a>

            <nav aria-label="Primary" class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600 dark:text-slate-300">
                <a href="#workflow" class="hover:text-[#1976D2] dark:hover:text-[#26C6DA] transition">Patient Journey</a>
                <a href="#modules" class="hover:text-[#1976D2] dark:hover:text-[#26C6DA] transition">Workstations</a>
                <a href="#revenue" class="hover:text-[#1976D2] dark:hover:text-[#26C6DA] transition">Revenue Control</a>
            </nav>

            <div class="flex items-center gap-2">
                <x-theme-toggle />
                @auth
                    <a href="{{ route('dashboard') }}" class="hms-btn-primary">
                        Open Workspace
                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                    </a>
                @else
                    <a href="{{ route('login') }}" class="hms-btn-secondary">Sign In</a>
                    @if(Route::has('register'))
                        <a href="{{ route('register') }}" class="hidden sm:inline-flex hms-btn-primary">Patient Portal</a>
                    @endif
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content">
        <!-- Hero -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            <div class="lg:col-span-7 space-y-6">
                <span class="hms-badge-teal">
                    <x-icon name="shield-check" class="w-3.5 h-3.5" />
                    Enterprise Healthcare Operations &amp; EHR
                </span>

                <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.1] text-slate-900 dark:text-white">
                    One connected platform from
                    <span class="text-[#1976D2] dark:text-[#4AA0EE]">front desk</span> to
                    <span class="text-[#009688] dark:text-[#26C6DA]">final receipt.</span>
                </h1>

                <p class="text-base sm:text-lg text-slate-600 dark:text-slate-300 leading-relaxed max-w-2xl">
                    Built for modern clinics and hospitals. Unify Reception, Triage, Doctor Consultations, Laboratory, Pharmacy POS, Inpatient Wards, SBAR Handover, and Revenue Protection with role-based access and full light/dark themes.
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    @auth
                        <a href="{{ route('dashboard') }}" class="hms-btn-primary py-3 px-6 text-sm">
                            Enter Your Workstation
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="hms-btn-primary py-3 px-6 text-sm">
                            Launch Live Demo / Sign In
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                    @endauth
                    <a href="#workflow" class="hms-btn-secondary py-3 px-6 text-sm">Explore Patient Flow</a>
                </div>

                <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-6 border-t border-slate-200 dark:border-[#24324B]">
                    <div><dt class="text-xs text-slate-500 dark:text-slate-400">Role Workstations</dt><dd class="text-2xl font-bold text-slate-900 dark:text-white mt-0.5">8</dd></div>
                    <div><dt class="text-xs text-slate-500 dark:text-slate-400">Clinical Scoring</dt><dd class="text-2xl font-bold text-[#1976D2] dark:text-[#4AA0EE] mt-0.5">NEWS2</dd></div>
                    <div><dt class="text-xs text-slate-500 dark:text-slate-400">Audit Trail</dt><dd class="text-2xl font-bold text-[#009688] dark:text-[#26C6DA] mt-0.5">100%</dd></div>
                    <div><dt class="text-xs text-slate-500 dark:text-slate-400">Theme Modes</dt><dd class="text-2xl font-bold text-slate-900 dark:text-white mt-0.5">Light / Dark</dd></div>
                </dl>
            </div>

            <!-- Live Workflow Preview Card -->
            <div class="lg:col-span-5">
                <div class="hms-card p-6 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 dark:border-[#24324B] pb-4">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#009688] dark:text-[#26C6DA]">Single-Encounter Lifecycle</p>
                            <h2 class="text-base font-bold text-slate-900 dark:text-white mt-0.5">Automatic Departmental Routing</h2>
                        </div>
                        <span class="hms-badge-success">Live Sync</span>
                    </div>

                    <ol class="space-y-2.5 text-sm">
                        @php
                            $previewSteps = [
                                ['icon' => 'user-plus', 'title' => 'Reception Check-In', 'meta' => 'Unique PT-ID & Visit queued', 'badge' => 'Queued', 'cls' => 'hms-badge-blue'],
                                ['icon' => 'heart-pulse', 'title' => 'Nurse Triage Desk', 'meta' => 'BP, Temp, Pulse, SpO2 & Priority', 'badge' => 'Triaged', 'cls' => 'hms-badge-cyan'],
                                ['icon' => 'stethoscope', 'title' => 'Doctor Consultation', 'meta' => 'SOAP notes, diagnosis, auto-billing', 'badge' => 'Active', 'cls' => 'hms-badge-blue'],
                                ['icon' => 'flask-conical', 'title' => 'Lab & Pharmacy Sync', 'meta' => 'Verified results & Bin Card stock', 'badge' => 'Auto-Billed', 'cls' => 'hms-badge-teal'],
                                ['icon' => 'credit-card', 'title' => 'Cashier & Receipt', 'meta' => 'M-Pesa / Cash / Card shift control', 'badge' => 'Settled', 'cls' => 'hms-badge-success'],
                            ];
                        @endphp
                        @foreach($previewSteps as $step)
                            <li class="hms-subcard p-3 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-9 h-9 rounded-xl bg-white dark:bg-[#111B2E] border border-slate-200 dark:border-[#24324B] text-[#1976D2] dark:text-[#26C6DA] flex items-center justify-center shrink-0">
                                        <x-icon :name="$step['icon']" class="w-4 h-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-900 dark:text-white text-xs sm:text-sm truncate">{{ $step['title'] }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ $step['meta'] }}</p>
                                    </div>
                                </div>
                                <span class="{{ $step['cls'] }} text-[10px] shrink-0">{{ $step['badge'] }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </section>

        <!-- Workflow Cards -->
        <section id="workflow" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 border-t border-slate-200 dark:border-[#24324B]">
            <div class="max-w-2xl mb-10">
                <p class="text-xs font-bold uppercase tracking-widest text-[#1976D2] dark:text-[#26C6DA]">End-to-End Coordination</p>
                <h2 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white mt-2">Designed for real hospital workflows</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @php
                    $journey = [
                        ['icon' => 'user-plus', 'title' => 'Reception & Registration', 'desc' => 'Instant lookup by Name, Phone, ID, or PT-Number with zero duplicate friction.'],
                        ['icon' => 'heart-pulse', 'title' => 'Clinical Triage & Vitals', 'desc' => 'Rapid baseline vitals capture with color-coded emergency priority routing.'],
                        ['icon' => 'stethoscope', 'title' => 'Consultation & Orders', 'desc' => 'Longitudinal patient history, e-orders, e-prescriptions, and automatic consultation fees.'],
                        ['icon' => 'bed-double', 'title' => 'Inpatient Wards & MAR', 'desc' => 'Live bed board, NEWS2 early warning alerts, cleaning turnaround, and SBAR shift handover.'],
                        ['icon' => 'pill', 'title' => 'Pharmacy, POS & Bin Card', 'desc' => 'Atomic stock deduction, walk-in OTC sales, printable labels, and audit trails.'],
                        ['icon' => 'shield-check', 'title' => 'Revenue Integrity', 'desc' => 'Two-man rule discounts, blind shift cash counts, and gap-free sequential receipts.'],
                    ];
                @endphp
                @foreach($journey as $card)
                    <div class="hms-card-interactive p-6 space-y-3">
                        <span class="w-10 h-10 rounded-xl bg-[#E3F2FD] dark:bg-blue-950/50 text-[#1976D2] dark:text-[#26C6DA] flex items-center justify-center">
                            <x-icon :name="$card['icon']" class="w-5 h-5" />
                        </span>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">{{ $card['title'] }}</h3>
                        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">{{ $card['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Modules & Revenue Band -->
        <section id="modules" class="bg-white dark:bg-[#0F172A] border-y border-slate-200 dark:border-[#24324B] py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-2 gap-10 items-center" id="revenue">
                <div class="space-y-4">
                    <span class="hms-badge-blue">Financial Integrity</span>
                    <h2 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">Zero unbilled care. Full accountability.</h2>
                    <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
                        Every lab order, dispensed medication, and consultation automatically reconciles against the master invoice—flagging shortages, unbilled units, and adjustment requests for dual sign-off.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="hms-subcard p-5 space-y-1.5">
                        <h3 class="font-bold text-slate-900 dark:text-white text-sm">Two-Man Approvals</h3>
                        <p class="text-xs text-slate-600 dark:text-slate-300">Discounts and write-offs require separate manager authorization.</p>
                    </div>
                    <div class="hms-subcard p-5 space-y-1.5">
                        <h3 class="font-bold text-slate-900 dark:text-white text-sm">Blind Cash Counts</h3>
                        <p class="text-xs text-slate-600 dark:text-slate-300">Shift closures log drawer variances and mandatory reasons.</p>
                    </div>
                    <div class="hms-subcard p-5 space-y-1.5">
                        <h3 class="font-bold text-slate-900 dark:text-white text-sm">No-Deletion Policy</h3>
                        <p class="text-xs text-slate-600 dark:text-slate-300">Charges are reversed with audit trails instead of deleted.</p>
                    </div>
                    <div class="hms-subcard p-5 space-y-1.5">
                        <h3 class="font-bold text-slate-900 dark:text-white text-sm">Sequential Receipts</h3>
                        <p class="text-xs text-slate-600 dark:text-slate-300">Locked transaction numbering eliminates duplicate or skipped receipts.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="py-10 px-4 sm:px-6 lg:px-8">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500 dark:text-slate-400">
            <div class="flex items-center gap-2">
                <x-application-logo class="w-6 h-6" />
                <span class="font-bold text-slate-800 dark:text-slate-200">LifeCare HMIS</span>
                <span>&bull; Integrated Hospital Operations Platform</span>
            </div>
            <div class="flex items-center gap-4">
                <a href="{{ route('login') }}" class="hover:text-[#1976D2] dark:hover:text-[#26C6DA] font-semibold">Staff Sign In</a>
                @if(Route::has('register'))
                    <a href="{{ route('register') }}" class="hover:text-[#1976D2] dark:hover:text-[#26C6DA] font-semibold">Patient Portal</a>
                @endif
                <span>v2.5</span>
            </div>
        </div>
    </footer>

</body>
</html>

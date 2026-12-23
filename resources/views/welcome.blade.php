<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>LifeCare HMIS — Unified Hospital Operations & Revenue Platform</title>
    <meta name="description" content="Connect reception, triage, doctors, lab, pharmacy, wards, billing, and revenue protection in one role-based hospital management platform.">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-slate-50 text-slate-900 selection:bg-blue-600 selection:text-white">

    <!-- Skip Link -->
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:rounded-lg focus:bg-blue-600 focus:text-white focus:text-sm focus:font-bold">
        Skip to content
    </a>

    <!-- Sticky Header -->
    <header class="sticky top-0 z-40 bg-slate-950/95 backdrop-blur border-b border-slate-800/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
                <x-application-logo class="w-9 h-9" />
                <div>
                    <span class="block font-extrabold text-sm text-white tracking-tight leading-none">LifeCare HMIS</span>
                    <span class="block text-[10px] font-semibold text-teal-400 uppercase tracking-widest mt-0.5 leading-none">Clinical &amp; Revenue Suite</span>
                </div>
            </a>

            <nav aria-label="Marketing navigation" class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-300">
                <a href="#workflow" class="hover:text-white transition">Patient Journey</a>
                <a href="#modules" class="hover:text-white transition">Workstations</a>
                <a href="#revenue-control" class="hover:text-white transition">Revenue Protection</a>
                <a href="#security" class="hover:text-white transition">Trust &amp; Access</a>
            </nav>

            <div class="flex items-center gap-2.5">
                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-sm font-bold transition shadow-sm shadow-blue-600/30">
                        Open Workspace
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:text-white hover:bg-slate-800 transition">
                        Sign In
                    </a>
                    @if(Route::has('register'))
                        <a href="{{ route('register') }}" class="hidden sm:inline-flex items-center px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-sm font-bold transition shadow-sm shadow-blue-600/30">
                            Patient Portal
                        </a>
                    @endif
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content">

        <!-- Hero Section -->
        <section class="relative overflow-hidden bg-slate-950 text-white">
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_rgba(37,99,235,0.22),_transparent_55%),radial-gradient(ellipse_at_bottom_left,_rgba(13,148,136,0.18),_transparent_55%)] pointer-events-none" aria-hidden="true"></div>

            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                <div class="lg:col-span-7 space-y-6">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-teal-500/10 border border-teal-500/30 text-teal-300 text-xs font-semibold">
                        <span class="w-2 h-2 rounded-full bg-teal-400" aria-hidden="true"></span>
                        Built for Modern Outpatient, Inpatient &amp; Diagnostic Facilities
                    </span>

                    <h1 class="text-4xl sm:text-5xl lg:text-[3.4rem] font-black tracking-tight leading-[1.08] text-white">
                        One unified platform from
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-teal-300">front desk to final receipt.</span>
                    </h1>

                    <p class="text-base sm:text-lg text-slate-300 leading-relaxed max-w-2xl">
                        LifeCare HMIS eliminates paper handoffs, stock discrepancies, and unbilled services. Every patient encounter flows seamlessly across Reception, Triage, Doctors, Laboratory, Pharmacy, Wards, and Billing—with real-time revenue protection built in.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        @auth
                            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-sm font-bold transition shadow-lg shadow-blue-600/25">
                                Enter Your Workstation
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-sm font-bold transition shadow-lg shadow-blue-600/25">
                                Launch Live Demo / Sign In
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        @endauth
                        <a href="#workflow" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-slate-800/80 hover:bg-slate-800 text-slate-100 border border-slate-700 text-sm font-semibold transition">
                            Explore Patient Flow
                        </a>
                    </div>

                    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-6 border-t border-slate-800/80">
                        <div>
                            <dt class="text-xs font-medium text-slate-400">Role Workstations</dt>
                            <dd class="text-2xl font-black text-white mt-0.5">8</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-slate-400">Billing Sync</dt>
                            <dd class="text-2xl font-black text-teal-300 mt-0.5">Real-Time</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-slate-400">Inventory Audit</dt>
                            <dd class="text-2xl font-black text-white mt-0.5">100%</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-slate-400">Tender Modes</dt>
                            <dd class="text-2xl font-black text-blue-300 mt-0.5">M-Pesa+</dd>
                        </div>
                    </dl>
                </div>

                <!-- Product Preview Card -->
                <div class="lg:col-span-5">
                    <div class="bg-slate-900/90 border border-slate-700/80 rounded-2xl p-6 shadow-2xl shadow-black/40 space-y-5">
                        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-teal-400">Live Workflow Snapshot</p>
                                <h2 class="text-base font-bold text-white mt-0.5">Single-Encounter Lifecycle</h2>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                                Auto-Routed
                            </span>
                        </div>

                        <ol class="space-y-3 text-sm">
                            @php
                                $previewSteps = [
                                    ['num' => '01', 'title' => 'Reception Check-In', 'meta' => 'Unique PT-ID & Encounter created', 'badge' => 'Queued', 'color' => 'blue'],
                                    ['num' => '02', 'title' => 'Nurse Triage Vitals', 'meta' => 'BP, Temp, Pulse, SpO2 & Priority', 'badge' => 'Priority Set', 'color' => 'sky'],
                                    ['num' => '03', 'title' => 'Doctor Consultation', 'meta' => 'SOAP notes, diagnosis, auto-billed OPD', 'badge' => 'Active', 'color' => 'teal'],
                                    ['num' => '04', 'title' => 'Lab & Pharmacy Sync', 'meta' => 'Results & Bin Card stock deduction', 'badge' => 'Auto-Charged', 'color' => 'indigo'],
                                    ['num' => '05', 'title' => 'Cashier & Receipt', 'meta' => 'Shift-gated M-Pesa / Cash / Card', 'badge' => 'Reconciled', 'color' => 'emerald'],
                                ];
                                $badgeClasses = [
                                    'blue' => 'bg-blue-500/15 text-blue-300 border-blue-500/30',
                                    'sky' => 'bg-sky-500/15 text-sky-300 border-sky-500/30',
                                    'teal' => 'bg-teal-500/15 text-teal-300 border-teal-500/30',
                                    'indigo' => 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30',
                                    'emerald' => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
                                ];
                            @endphp
                            @foreach($previewSteps as $step)
                                <li class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-800/70 border border-slate-700/60">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="w-8 h-8 rounded-lg bg-slate-900 border border-slate-700 text-xs font-mono font-bold text-slate-300 flex items-center justify-center shrink-0">
                                            {{ $step['num'] }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-bold text-white text-xs sm:text-sm truncate">{{ $step['title'] }}</p>
                                            <p class="text-xs text-slate-400 truncate">{{ $step['meta'] }}</p>
                                        </div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold border shrink-0 {{ $badgeClasses[$step['color']] }}">
                                        {{ $step['badge'] }}
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <!-- End-to-End Patient Journey -->
        <section id="workflow" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-20">
            <div class="max-w-2xl mb-12">
                <p class="text-xs font-bold uppercase tracking-widest text-blue-600">Seamless Care Coordination</p>
                <h2 class="text-3xl font-black tracking-tight text-slate-900 mt-2">Every handoff happens automatically</h2>
                <p class="text-slate-600 mt-3 text-base">
                    No shouting down hallways or re-typing forms. Completing a step at one desk immediately routes the patient and posts accurate charges to the master invoice.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @php
                    $journey = [
                        ['step' => 'Step 1', 'title' => 'Reception & Registration', 'desc' => 'Instant search by Name, Phone, National ID, or Patient Number. Start OPD, ER, or IPD visits in seconds.'],
                        ['step' => 'Step 2', 'title' => 'Clinical Triage Desk', 'desc' => 'Capture BP, temperature, SpO2, pulse, weight, height, chief complaints, and emergency priority tags.'],
                        ['step' => 'Step 3', 'title' => 'Doctor Consultation Room', 'desc' => 'Review triage baselines, past visit history, order diagnostics, e-prescribe from live stock, and auto-post fees.'],
                        ['step' => 'Step 4', 'title' => 'Diagnostics Laboratory', 'desc' => 'Track ordered → sample collected → analyzing → completed with printable diagnostic reports and auto-return to doctor.'],
                        ['step' => 'Step 5', 'title' => 'Pharmacy, POS & Bin Card', 'desc' => 'Dispense prescriptions with atomic stock deduction, walk-in OTC sales, printable labels, and immutable audit trails.'],
                        ['step' => 'Step 6', 'title' => 'Cashier & Revenue Protection', 'desc' => 'Shift-gated checkout supporting M-Pesa, Cash, Card, and Insurance with sequential official receipts.'],
                    ];
                @endphp
                @foreach($journey as $card)
                    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm hover:shadow-md hover:border-blue-300 transition">
                        <span class="inline-block text-xs font-bold uppercase tracking-wider text-teal-700 bg-teal-50 border border-teal-200 px-2.5 py-1 rounded-full">
                            {{ $card['step'] }}
                        </span>
                        <h3 class="text-lg font-bold text-slate-900 mt-4">{{ $card['title'] }}</h3>
                        <p class="text-sm text-slate-600 mt-2 leading-relaxed">{{ $card['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Role-Based Workstations -->
        <section id="modules" class="bg-white border-y border-slate-200 py-16 sm:py-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-12">
                    <div class="max-w-2xl">
                        <p class="text-xs font-bold uppercase tracking-widest text-teal-600">Focused Interfaces</p>
                        <h2 class="text-3xl font-black tracking-tight text-slate-900 mt-2">Designed for every hospital role</h2>
                    </div>
                    <p class="text-sm text-slate-600 max-w-md">
                        Strict server-side role permissions ensure each team member sees only the tools they need—reducing training time and preventing accidental changes.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @php
                        $roles = [
                            ['name' => 'Hospital Admin', 'desc' => 'Executive command center, live flow tracking, staff directory, and revenue audits.', 'tag' => 'Full Oversight'],
                            ['name' => 'Medical Doctor', 'desc' => 'Prioritized consult queue, e-orders, e-prescriptions, and longitudinal charts.', 'tag' => 'Clinical'],
                            ['name' => 'Nurse & Triage', 'desc' => 'Fast vitals intake, inpatient MAR sign-offs, SOAP care, and shift handover board.', 'tag' => 'Care Delivery'],
                            ['name' => 'Lab Technologist', 'desc' => 'Specimen accessioning, result logging, and verified diagnostic lab slips.', 'tag' => 'Diagnostics'],
                            ['name' => 'Pharmacist', 'desc' => 'Dispensing queue, low-stock alerts, retail OTC POS, and Bin Card ledger.', 'tag' => 'Inventory'],
                            ['name' => 'Cashier / Accounts', 'desc' => 'Opening float, multi-tender checkout, blind cash count, and sequential receipts.', 'tag' => 'Finance'],
                            ['name' => 'Receptionist', 'desc' => 'Walk-in onboarding, duplicate prevention search, and instant visit check-in.', 'tag' => 'Front Desk'],
                            ['name' => 'Patient Portal', 'desc' => 'Self-service appointment requests, visit tracking, and downloadable summaries.', 'tag' => 'Self-Service'],
                        ];
                    @endphp
                    @foreach($roles as $r)
                        <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200/80 hover:bg-white hover:border-blue-300 transition flex flex-col justify-between">
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-blue-700">{{ $r['tag'] }}</span>
                                <h3 class="text-base font-bold text-slate-900 mt-1.5">{{ $r['name'] }}</h3>
                                <p class="text-sm text-slate-600 mt-2 leading-relaxed">{{ $r['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- Revenue Protection Highlight -->
        <section id="revenue-control" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-20">
            <div class="rounded-3xl bg-slate-900 text-white p-8 sm:p-12 overflow-hidden relative border border-slate-800">
                <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,_rgba(79,70,229,0.28),_transparent_50%)] pointer-events-none" aria-hidden="true"></div>

                <div class="relative grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                    <div class="lg:col-span-6 space-y-5">
                        <span class="inline-flex items-center px-3 py-1 rounded-full bg-indigo-500/20 border border-indigo-400/30 text-indigo-200 text-xs font-semibold">
                            Built-In Financial Integrity
                        </span>
                        <h2 class="text-3xl font-black tracking-tight leading-tight">Stop revenue leakage before it reaches the balance sheet</h2>
                        <p class="text-slate-300 text-sm sm:text-base leading-relaxed">
                            LifeCare HMIS cross-checks clinical activity against posted bills automatically—flagging unbilled lab tests, pharmacy unit gaps, and cashier drawer variances in real time.
                        </p>
                    </div>

                    <div class="lg:col-span-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-5 rounded-2xl bg-slate-800/80 border border-slate-700/80">
                            <h3 class="font-bold text-white text-sm">Two-Man Approvals</h3>
                            <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">Discounts, refunds, and write-offs require separate manager sign-off—no self-approval allowed.</p>
                        </div>
                        <div class="p-5 rounded-2xl bg-slate-800/80 border border-slate-700/80">
                            <h3 class="font-bold text-white text-sm">No-Deletion Audit Policy</h3>
                            <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">Charges are reversed with mandatory reason notes, preserving the complete financial trail.</p>
                        </div>
                        <div class="p-5 rounded-2xl bg-slate-800/80 border border-slate-700/80">
                            <h3 class="font-bold text-white text-sm">Blind Cash Reconciliation</h3>
                            <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">Cashiers count drawers before closing shifts; shortages trigger instant variance flags.</p>
                        </div>
                        <div class="p-5 rounded-2xl bg-slate-800/80 border border-slate-700/80">
                            <h3 class="font-bold text-white text-sm">Sequential Receipts</h3>
                            <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">Gap-free receipt numbering (RCT-000001) generated inside locked database transactions.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Security & Accessibility Callout -->
        <section id="security" class="bg-slate-100 border-t border-slate-200 py-14">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-3 gap-6 text-sm">
                <div class="bg-white rounded-2xl p-6 border border-slate-200">
                    <h3 class="font-bold text-slate-900">Strict Access Control</h3>
                    <p class="text-slate-600 mt-1.5">Authenticated routes, role-based middleware guards, security response headers, and admin password re-verification for staff edits.</p>
                </div>
                <div class="bg-white rounded-2xl p-6 border border-slate-200">
                    <h3 class="font-bold text-slate-900">Accessible by Design</h3>
                    <p class="text-slate-600 mt-1.5">High-contrast color tokens, full keyboard navigation, screen-reader labels, skip links, and responsive mobile/tablet layouts.</p>
                </div>
                <div class="bg-white rounded-2xl p-6 border border-slate-200">
                    <h3 class="font-bold text-slate-900">Ready for Your Pitch</h3>
                    <p class="text-slate-600 mt-1.5">Pre-configured with wards, beds, lab panels, pharmacy formulary, and service catalogue items for realistic end-to-end walkthroughs.</p>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="bg-slate-950 text-slate-400 py-10 border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs">
            <div class="flex items-center gap-2.5">
                <x-application-logo class="w-7 h-7" />
                <span class="text-slate-200 font-bold">LifeCare HMIS</span>
                <span>&bull; Integrated Hospital Operations &amp; Revenue Platform</span>
            </div>
            <div class="flex items-center gap-4">
                <a href="{{ route('login') }}" class="hover:text-white font-semibold transition">Staff Sign In</a>
                @if(Route::has('register'))
                    <a href="{{ route('register') }}" class="hover:text-white font-semibold transition">Patient Portal</a>
                @endif
                <span class="text-slate-500">v2.4</span>
            </div>
        </div>
    </footer>

</body>
</html>

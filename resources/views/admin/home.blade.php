<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="hms-page-title">Hospital Operations Command Center</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    {{ $hospital?->name ?? 'Hospital' }}
                    @if($hospital?->suite)
                        &bull; <span class="font-semibold text-[#009688] dark:text-[#26C6DA]">{{ $hospital->suite->name }}</span>
                    @endif
                    &bull; Live clinical throughput, inpatient capacity, and financial overview
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('wards.index') }}" class="hms-btn-secondary">
                    <x-icon name="bed-double" class="w-4 h-4" />
                    Bed Board
                </a>
                <a href="{{ route('patients.index') }}" class="hms-btn-primary">
                    <x-icon name="user-plus" class="w-4 h-4" />
                    Register Patient
                </a>
            </div>
        </div>
    </x-slot>

    @php
        $totalBedsSafe = max(1, (int) ($totalBeds ?? 0));
        $occPct = round((($occupiedBeds ?? 0) / $totalBedsSafe) * 100);
        $availPct = round((($availableBeds ?? 0) / $totalBedsSafe) * 100);
        $cleanPct = round((($cleaningBeds ?? 0) / $totalBedsSafe) * 100);
        $maintPct = max(0, 100 - $occPct - $availPct - $cleanPct);

        // SVG donut circumference for r=54
        $circ = 2 * pi() * 54;
        $occDash = ($occPct / 100) * $circ;
        $availDash = ($availPct / 100) * $circ;
        $cleanDash = ($cleanPct / 100) * $circ;
        $maintDash = (($totalBeds ?? 0) > 0 && ($maintenanceBeds ?? 0) > 0) ? (($maintenanceBeds / $totalBedsSafe) * $circ) : 0;

        $totalFinance = max(1, (float) ($totalRevenue ?? 0) + (float) ($pendingReceivables ?? 0));
        $collectedRatio = round(((float) ($totalRevenue ?? 0) / $totalFinance) * 100);

        $stages = [
            ['label' => 'Waiting Triage', 'count' => $stageCounts['waiting_triage'] ?? 0, 'route' => 'triage.index', 'color' => '#26C6DA'],
            ['label' => 'Doctor Queue', 'count' => $stageCounts['waiting_doctor'] ?? 0, 'route' => 'doctor.queue', 'color' => '#1976D2'],
            ['label' => 'Laboratory', 'count' => $stageCounts['waiting_lab'] ?? 0, 'route' => 'lab.index', 'color' => '#7E57C2'],
            ['label' => 'Pharmacy', 'count' => $stageCounts['waiting_pharmacy'] ?? 0, 'route' => 'pharmacy.index', 'color' => '#009688'],
            ['label' => 'Billing Desk', 'count' => $stageCounts['waiting_billing'] ?? 0, 'route' => 'billing.index', 'color' => '#ED9C24'],
            ['label' => 'Discharged', 'count' => $stageCounts['discharged'] ?? 0, 'route' => 'ehr.index', 'color' => '#2E7D32'],
        ];
        $pipelineMax = max(1, collect($stages)->max('count'));
    @endphp

    <div class="space-y-6">

        @if(session('message'))
            <div role="status" class="hms-alert-success">
                <x-icon name="check-circle" class="w-4 h-4 shrink-0" />
                <span>{{ session('message') }}</span>
            </div>
        @endif

        <!-- Emergency / Clinical Escalation Banner (Real EWS Data) -->
        @if(($criticalInpatients ?? collect())->count() > 0)
            <div role="alert" class="hms-alert-error flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start sm:items-center gap-3">
                    <x-icon name="alert-triangle" class="w-5 h-5 shrink-0 mt-0.5 sm:mt-0" />
                    <div>
                        <p class="font-bold">Clinical Escalation Alert &mdash; {{ $criticalInpatients->count() }} Inpatient{{ $criticalInpatients->count() === 1 ? '' : 's' }} Requiring Review</p>
                        <p class="text-xs opacity-90 mt-0.5">
                            @foreach($criticalInpatients->take(3) as $ci)
                                {{ $ci->patient->name ?? 'Patient' }} ({{ $ci->bed->bed_number ?? '-' }}, EWS {{ $ci->latestVital?->earlyWarning()['score'] }}){{ !$loop->last ? ' • ' : '' }}
                            @endforeach
                        </p>
                    </div>
                </div>
                <a href="{{ route('wards.handover') }}" class="hms-btn-danger shrink-0">
                    Open Handover Board
                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                </a>
            </div>
        @endif

        <!-- 4 Executive KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="hms-card p-5 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Collected Revenue</span>
                    <span class="w-9 h-9 rounded-xl bg-[#E8F5E9] dark:bg-emerald-950/50 text-[#2E7D32] dark:text-emerald-400 flex items-center justify-center">
                        <x-icon name="wallet" class="w-[18px] h-[18px]" />
                    </span>
                </div>
                <div>
                    <p class="text-2xl font-bold text-slate-900 dark:text-white tabular-nums">
                        KES {{ number_format($totalRevenue ?? 0, 2) }}
                    </p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 tabular-nums">
                        Pending: <strong class="text-[#B26A00] dark:text-amber-400">KES {{ number_format($pendingReceivables ?? 0, 2) }}</strong>
                    </p>
                </div>
            </div>

            <div class="hms-card p-5 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Registered Patients</span>
                    <span class="w-9 h-9 rounded-xl bg-[#E3F2FD] dark:bg-blue-950/50 text-[#1976D2] dark:text-blue-400 flex items-center justify-center">
                        <x-icon name="users" class="w-[18px] h-[18px]" />
                    </span>
                </div>
                <div>
                    <p class="text-2xl font-bold text-slate-900 dark:text-white tabular-nums">
                        {{ number_format($registeredPatients ?? 0) }}
                    </p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        {{ number_format($totalVisits ?? 0) }} clinical visits &bull; {{ number_format($appointmentsCount ?? 0) }} appointments
                    </p>
                </div>
            </div>

            <div class="hms-card p-5 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Available Beds</span>
                    <span class="w-9 h-9 rounded-xl bg-[#E0F2F1] dark:bg-teal-950/50 text-[#009688] dark:text-teal-400 flex items-center justify-center">
                        <x-icon name="bed-double" class="w-[18px] h-[18px]" />
                    </span>
                </div>
                <div>
                    <p class="text-2xl font-bold text-slate-900 dark:text-white tabular-nums">
                        {{ $availableBeds ?? 0 }} <span class="text-sm font-medium text-slate-500 dark:text-slate-400">/ {{ $totalBeds ?? 0 }} beds</span>
                    </p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        {{ $occupancyRate ?? 0 }}% occupancy &bull; {{ $cleaningBeds ?? 0 }} in cleaning
                    </p>
                </div>
            </div>

            <div class="hms-card p-5 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Active Clinicians</span>
                    <span class="w-9 h-9 rounded-xl bg-cyan-50 dark:bg-cyan-950/50 text-[#008B9E] dark:text-[#26C6DA] flex items-center justify-center">
                        <x-icon name="stethoscope" class="w-[18px] h-[18px]" />
                    </span>
                </div>
                <div>
                    <p class="text-2xl font-bold text-slate-900 dark:text-white tabular-nums">
                        {{ $activeClinicians ?? 0 }}
                    </p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        <a href="{{ route('employees.index') }}" class="text-[#1976D2] dark:text-[#64B5F6] font-semibold hover:underline">Manage staff directory &rarr;</a>
                    </p>
                </div>
            </div>
        </div>

        <!-- Analytics Row: Patient Flow Chart + Bed Occupancy Donut -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Patient Flow Pipeline Bar Chart -->
            <section class="lg:col-span-7 hms-card p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="hms-section-title text-base">Patient Journey Distribution</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Live encounter volume across hospital departments</p>
                    </div>
                    <a href="{{ route('ehr.index') }}" class="text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6] hover:underline">
                        View all records
                    </a>
                </div>

                <div class="space-y-3.5" role="list" aria-label="Encounter volume by department">
                    @foreach($stages as $st)
                        <a href="{{ route($st['route']) }}" role="listitem" class="block group">
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-semibold text-slate-700 dark:text-slate-200 group-hover:text-[#1976D2] dark:group-hover:text-[#26C6DA] transition">{{ $st['label'] }}</span>
                                <span class="font-bold text-slate-900 dark:text-white tabular-nums">{{ $st['count'] }}</span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-slate-100 dark:bg-[#17233B] overflow-hidden" aria-hidden="true">
                                <div class="h-full rounded-full transition-all duration-300"
                                     style="width: {{ max($st['count'] > 0 ? 4 : 0, round(($st['count'] / $pipelineMax) * 100)) }}%; background-color: {{ $st['color'] }};"></div>
                            </div>
                        </a>
                    @endforeach
                </div>

                <!-- Revenue Collection Mini-Bar -->
                <div class="pt-4 border-t border-slate-100 dark:border-[#1C2A42] space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-slate-600 dark:text-slate-300">Revenue Collection Rate</span>
                        <span class="font-bold text-[#2E7D32] dark:text-emerald-400 tabular-nums">{{ $collectedRatio }}% collected</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-[#FFF8E1] dark:bg-amber-950/50 overflow-hidden" aria-hidden="true">
                        <div class="h-full rounded-full bg-[#2E7D32] dark:bg-emerald-500" style="width: {{ $collectedRatio }}%"></div>
                    </div>
                </div>
            </section>

            <!-- Bed Occupancy Donut Chart + Pending Tasks -->
            <div class="lg:col-span-5 space-y-5">
                <section class="hms-card p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="hms-section-title text-base">Inpatient Bed Capacity</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Real-time status across all wards</p>
                        </div>
                        <a href="{{ route('wards.index') }}" class="text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6] hover:underline">Manage</a>
                    </div>

                    <div class="flex items-center gap-6">
                        <div class="relative w-32 h-32 shrink-0">
                            <svg viewBox="0 0 128 128" class="w-32 h-32 -rotate-90" role="img" aria-label="Bed occupancy chart: {{ $occupancyRate ?? 0 }} percent occupied">
                                <circle cx="64" cy="64" r="54" fill="none" class="stroke-slate-100 dark:stroke-[#17233B]" stroke-width="14" />
                                @if(($totalBeds ?? 0) > 0)
                                    <circle cx="64" cy="64" r="54" fill="none" stroke="#1976D2" stroke-width="14"
                                            stroke-dasharray="{{ $occDash }} {{ $circ }}" stroke-dashoffset="0" stroke-linecap="butt" />
                                    <circle cx="64" cy="64" r="54" fill="none" stroke="#009688" stroke-width="14"
                                            stroke-dasharray="{{ $availDash }} {{ $circ }}" stroke-dashoffset="-{{ $occDash }}" stroke-linecap="butt" />
                                    <circle cx="64" cy="64" r="54" fill="none" stroke="#ED9C24" stroke-width="14"
                                            stroke-dasharray="{{ $cleanDash }} {{ $circ }}" stroke-dashoffset="-{{ $occDash + $availDash }}" stroke-linecap="butt" />
                                    @if($maintDash > 0)
                                        <circle cx="64" cy="64" r="54" fill="none" stroke="#64748B" stroke-width="14"
                                                stroke-dasharray="{{ $maintDash }} {{ $circ }}" stroke-dashoffset="-{{ $occDash + $availDash + $cleanDash }}" stroke-linecap="butt" />
                                    @endif
                                @endif
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                                <span class="text-xl font-bold text-slate-900 dark:text-white tabular-nums">{{ $occupancyRate ?? 0 }}%</span>
                                <span class="text-[10px] font-medium uppercase tracking-wider text-slate-500">Occupied</span>
                            </div>
                        </div>

                        <ul class="flex-1 space-y-2 text-xs">
                            <li class="flex items-center justify-between">
                                <span class="flex items-center gap-2 text-slate-600 dark:text-slate-300"><span class="w-2.5 h-2.5 rounded-full bg-[#1976D2]"></span>Occupied</span>
                                <strong class="tabular-nums text-slate-900 dark:text-white">{{ $occupiedBeds ?? 0 }}</strong>
                            </li>
                            <li class="flex items-center justify-between">
                                <span class="flex items-center gap-2 text-slate-600 dark:text-slate-300"><span class="w-2.5 h-2.5 rounded-full bg-[#009688]"></span>Clean &amp; Ready</span>
                                <strong class="tabular-nums text-slate-900 dark:text-white">{{ $availableBeds ?? 0 }}</strong>
                            </li>
                            <li class="flex items-center justify-between">
                                <span class="flex items-center gap-2 text-slate-600 dark:text-slate-300"><span class="w-2.5 h-2.5 rounded-full bg-[#ED9C24]"></span>Turnaround</span>
                                <strong class="tabular-nums text-slate-900 dark:text-white">{{ $cleaningBeds ?? 0 }}</strong>
                            </li>
                            <li class="flex items-center justify-between">
                                <span class="flex items-center gap-2 text-slate-600 dark:text-slate-300"><span class="w-2.5 h-2.5 rounded-full bg-slate-500"></span>Maintenance</span>
                                <strong class="tabular-nums text-slate-900 dark:text-white">{{ $maintenanceBeds ?? 0 }}</strong>
                            </li>
                        </ul>
                    </div>
                </section>

                <!-- Pending Operational Tasks -->
                <section class="hms-card p-5 space-y-3">
                    <h2 class="hms-section-title text-sm">Pending Tasks &amp; Alerts</h2>
                    <div class="grid grid-cols-2 gap-2.5 text-xs">
                        <a href="{{ route('lab.index') }}" class="hms-subcard p-3 hover:border-[#1976D2] transition flex items-center justify-between">
                            <span class="text-slate-600 dark:text-slate-300 font-medium">Pending Labs</span>
                            <span class="hms-badge-blue tabular-nums">{{ $pendingLabCount ?? 0 }}</span>
                        </a>
                        <a href="{{ route('pharmacy.index') }}" class="hms-subcard p-3 hover:border-[#009688] transition flex items-center justify-between">
                            <span class="text-slate-600 dark:text-slate-300 font-medium">Pending Rx</span>
                            <span class="hms-badge-teal tabular-nums">{{ $pendingRxCount ?? 0 }}</span>
                        </a>
                        <a href="{{ route('pharmacy.index') }}" class="hms-subcard p-3 hover:border-[#D32F2F] transition flex items-center justify-between">
                            <span class="text-slate-600 dark:text-slate-300 font-medium">Low Stock</span>
                            <span class="{{ ($lowStockCount ?? 0) > 0 ? 'hms-badge-danger' : 'hms-badge-success' }} tabular-nums">{{ $lowStockCount ?? 0 }}</span>
                        </a>
                        <a href="{{ route('revenue.index') }}" class="hms-subcard p-3 hover:border-[#ED9C24] transition flex items-center justify-between">
                            <span class="text-slate-600 dark:text-slate-300 font-medium">Approvals</span>
                            <span class="{{ ($pendingAdjustments ?? 0) > 0 ? 'hms-badge-warning' : 'hms-badge-neutral' }} tabular-nums">{{ $pendingAdjustments ?? 0 }}</span>
                        </a>
                    </div>
                </section>
            </div>
        </div>

        <!-- Recent Patient Activity Table -->
        <section class="hms-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-[#24324B] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="hms-section-title text-base">Recent Patient Encounters</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Latest visits and current departmental status</p>
                </div>
                <a href="{{ route('patients.index') }}" class="text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6] hover:underline">
                    Open Reception Desk &rarr;
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th scope="col" class="hms-th">Patient</th>
                            <th scope="col" class="hms-th">Encounter ID</th>
                            <th scope="col" class="hms-th">Visit Type</th>
                            <th scope="col" class="hms-th">Current Stage</th>
                            <th scope="col" class="hms-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($encounters ?? [] as $enc)
                            @php
                                $badgeClass = match($enc->status) {
                                    'waiting_triage' => 'hms-badge-cyan',
                                    'waiting_doctor', 'in_consultation' => 'hms-badge-blue',
                                    'waiting_lab' => 'hms-badge-neutral',
                                    'waiting_pharmacy' => 'hms-badge-teal',
                                    'waiting_billing' => 'hms-badge-warning',
                                    'discharged' => 'hms-badge-success',
                                    default => 'hms-badge-blue',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-[#17233B]/70 transition">
                                <td class="hms-td font-semibold text-slate-900 dark:text-white">
                                    {{ $enc->patient->name ?? 'Unknown Patient' }}
                                </td>
                                <td class="hms-td font-mono text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6]">
                                    {{ $enc->encounter_number }}
                                </td>
                                <td class="hms-td text-xs font-semibold">
                                    {{ $enc->type }}
                                </td>
                                <td class="hms-td">
                                    <span class="{{ $badgeClass }} uppercase text-[10px]">
                                        {{ str_replace('_', ' ', $enc->status) }}
                                    </span>
                                </td>
                                <td class="hms-td text-right whitespace-nowrap text-xs font-semibold">
                                    @if($enc->status === 'waiting_triage')
                                        <a href="{{ route('triage.create', $enc->id) }}" class="text-[#1976D2] dark:text-[#64B5F6] hover:underline">Take Vitals &rarr;</a>
                                    @elseif(in_array($enc->status, ['waiting_doctor', 'in_consultation'], true))
                                        <a href="{{ route('doctor.consult', $enc->id) }}" class="text-[#1976D2] dark:text-[#64B5F6] hover:underline">Open Consult &rarr;</a>
                                    @elseif($enc->status === 'waiting_lab')
                                        <a href="{{ route('lab.index') }}" class="text-[#1976D2] dark:text-[#64B5F6] hover:underline">View Lab &rarr;</a>
                                    @elseif($enc->status === 'waiting_pharmacy')
                                        <a href="{{ route('pharmacy.index') }}" class="text-[#009688] dark:text-[#26C6DA] hover:underline">Dispense &rarr;</a>
                                    @elseif($enc->status === 'waiting_billing')
                                        <a href="{{ route('billing.show', $enc->id) }}" class="text-[#B26A00] dark:text-amber-400 hover:underline">Checkout &rarr;</a>
                                    @elseif($enc->status === 'admitted')
                                        <a href="{{ route('wards.index') }}" class="text-[#1976D2] dark:text-[#64B5F6] hover:underline">Ward Board &rarr;</a>
                                    @else
                                        <a href="{{ route('patients.history', $enc->patient_id) }}" class="text-slate-600 dark:text-slate-300 hover:underline">View Chart &rarr;</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                    No encounters recorded yet. <a href="{{ route('patients.index') }}" class="text-[#1976D2] font-semibold hover:underline">Register your first patient</a>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>

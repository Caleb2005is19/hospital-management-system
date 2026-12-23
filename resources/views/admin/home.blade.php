<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-slate-900 dark:text-white">
                    Hospital Operations Command Center
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Real-time clinical throughput, ward capacity, and revenue performance
                </p>
            </div>
            <div class="flex items-center gap-2.5 self-start sm:self-auto">
                <a href="{{ route('patients.index') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition">
                    <span aria-hidden="true">+</span> Register Patient
                </a>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" aria-hidden="true"></span>
                    System Online
                </span>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">

        @if(session('message'))
            <div role="status" class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-medium">
                {{ session('message') }}
            </div>
        @endif

        <!-- Executive KPI Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Collected Revenue</span>
                    <span class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-2 font-mono">
                    KES {{ number_format($totalRevenue ?? 0, 2) }}
                </p>
                <a href="{{ route('billing.index') }}" class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:underline mt-2 inline-block">
                    View billing desk &rarr;
                </a>
            </div>

            <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Active Clinicians</span>
                    <span class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 flex items-center justify-center" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </span>
                </div>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-2">
                    {{ $activeClinicians ?? 0 }}
                </p>
                <a href="{{ route('employees.index') }}" class="text-xs font-semibold text-blue-700 dark:text-blue-400 hover:underline mt-2 inline-block">
                    Manage staff &rarr;
                </a>
            </div>

            <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Patients &amp; Visits</span>
                    <span class="w-8 h-8 rounded-lg bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400 flex items-center justify-center" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </span>
                </div>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-2">
                    {{ $registeredPatients ?? 0 }} <span class="text-sm font-semibold text-slate-500">/ {{ $totalVisits ?? 0 }} visits</span>
                </p>
                <a href="{{ route('ehr.index') }}" class="text-xs font-semibold text-teal-700 dark:text-teal-400 hover:underline mt-2 inline-block">
                    Open EHR archive &rarr;
                </a>
            </div>

            <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Bed Occupancy</span>
                    <span class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6"/></svg>
                    </span>
                </div>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-2">
                    {{ $occupancyRate ?? 0 }}% <span class="text-sm font-semibold text-slate-500">({{ $occupiedBeds ?? 0 }}/{{ $totalBeds ?? 0 }})</span>
                </p>
                <a href="{{ route('wards.index') }}" class="text-xs font-semibold text-indigo-700 dark:text-indigo-400 hover:underline mt-2 inline-block">
                    Manage wards &rarr;
                </a>
            </div>
        </div>

        <!-- Visual Patient Flow Pipeline -->
        <section aria-labelledby="pipeline-heading" class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 id="pipeline-heading" class="text-base font-bold text-slate-900 dark:text-white">Live Patient Journey Pipeline</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Active encounters grouped by current hospital station</p>
                </div>
                <div class="flex items-center gap-3 text-xs font-semibold">
                    <span class="px-2.5 py-1 rounded-full bg-purple-50 dark:bg-purple-950/40 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-800">
                        {{ $pendingLabCount ?? 0 }} Lab Orders
                    </span>
                    <span class="px-2.5 py-1 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                        {{ $pendingRxCount ?? 0 }} Pending Rx
                    </span>
                    @if(($lowStockCount ?? 0) > 0)
                        <span class="px-2.5 py-1 rounded-full bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                            {{ $lowStockCount }} Low Stock
                        </span>
                    @endif
                </div>
            </div>

            @php
                $stages = [
                    ['label' => 'Triage', 'count' => $stageCounts['waiting_triage'] ?? 0, 'route' => 'triage.index', 'bar' => 'bg-sky-500', 'text' => 'text-sky-700 dark:text-sky-300'],
                    ['label' => 'Doctor', 'count' => $stageCounts['waiting_doctor'] ?? 0, 'route' => 'doctor.queue', 'bar' => 'bg-blue-600', 'text' => 'text-blue-700 dark:text-blue-300'],
                    ['label' => 'Lab', 'count' => $stageCounts['waiting_lab'] ?? 0, 'route' => 'lab.index', 'bar' => 'bg-purple-600', 'text' => 'text-purple-700 dark:text-purple-300'],
                    ['label' => 'Pharmacy', 'count' => $stageCounts['waiting_pharmacy'] ?? 0, 'route' => 'pharmacy.index', 'bar' => 'bg-teal-600', 'text' => 'text-teal-700 dark:text-teal-300'],
                    ['label' => 'Billing', 'count' => $stageCounts['waiting_billing'] ?? 0, 'route' => 'billing.index', 'bar' => 'bg-amber-500', 'text' => 'text-amber-700 dark:text-amber-300'],
                    ['label' => 'Discharged', 'count' => $stageCounts['discharged'] ?? 0, 'route' => 'ehr.index', 'bar' => 'bg-emerald-600', 'text' => 'text-emerald-700 dark:text-emerald-300'],
                ];
                $pipelineMax = max(1, collect($stages)->max('count'));
            @endphp

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                @foreach($stages as $st)
                    <a href="{{ route($st['route']) }}"
                       class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 hover:border-blue-400 transition flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-600 dark:text-slate-300">{{ $st['label'] }}</span>
                            <span class="text-lg font-black {{ $st['text'] }}">{{ $st['count'] }}</span>
                        </div>
                        <div class="w-full h-1.5 bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden" aria-hidden="true">
                            <div class="h-full rounded-full {{ $st['bar'] }}" style="width: {{ round(($st['count'] / $pipelineMax) * 100) }}%"></div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>

        <!-- Quick Department Jump Grid -->
        <section aria-labelledby="quick-jump-heading" class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <h2 id="quick-jump-heading" class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-3.5">
                Quick Department Access
            </h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3 text-center">
                @php
                    $departments = [
                        ['label' => 'Reception', 'route' => 'patients.index', 'desc' => 'Intake'],
                        ['label' => 'Triage', 'route' => 'triage.index', 'desc' => 'Vitals'],
                        ['label' => 'Doctor', 'route' => 'doctor.queue', 'desc' => 'Consult'],
                        ['label' => 'Laboratory', 'route' => 'lab.index', 'desc' => 'Results'],
                        ['label' => 'Pharmacy', 'route' => 'pharmacy.index', 'desc' => 'Stock & Rx'],
                        ['label' => 'Wards', 'route' => 'wards.index', 'desc' => 'Inpatient'],
                        ['label' => 'Billing', 'route' => 'billing.index', 'desc' => 'Cashier'],
                        ['label' => 'Revenue', 'route' => 'revenue.index', 'desc' => 'Anti-Fraud'],
                    ];
                @endphp
                @foreach($departments as $dept)
                    <a href="{{ route($dept['route']) }}"
                       class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 hover:bg-blue-50 dark:hover:bg-blue-950/30 hover:border-blue-400 transition group">
                        <span class="block text-xs font-extrabold text-slate-900 dark:text-white group-hover:text-blue-700 dark:group-hover:text-blue-300">
                            {{ $dept['label'] }}
                        </span>
                        <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $dept['desc'] }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        <!-- Live Patient Flow Tracker Table -->
        <section aria-labelledby="tracker-heading" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 id="tracker-heading" class="text-base font-bold text-slate-900 dark:text-white">Live Patient Flow Tracker</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Recent encounters and their active clinical stage</p>
                </div>
                <a href="{{ route('ehr.index') }}" class="text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline">
                    Browse all records &rarr;
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-xs uppercase font-bold text-slate-500 dark:text-slate-400 tracking-wider border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th scope="col" class="py-3 px-5">Patient</th>
                            <th scope="col" class="py-3 px-5">Encounter ID</th>
                            <th scope="col" class="py-3 px-5">Visit Type</th>
                            <th scope="col" class="py-3 px-5">Current Stage</th>
                            <th scope="col" class="py-3 px-5 text-right">Next Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($encounters ?? [] as $enc)
                            @php
                                $stageStyles = [
                                    'waiting_triage' => 'bg-sky-50 text-sky-800 border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800',
                                    'waiting_doctor' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800',
                                    'in_consultation' => 'bg-blue-100 text-blue-900 border-blue-300 dark:bg-blue-900/50 dark:text-blue-200 dark:border-blue-700',
                                    'waiting_lab' => 'bg-purple-50 text-purple-800 border-purple-200 dark:bg-purple-950/50 dark:text-purple-300 dark:border-purple-800',
                                    'waiting_pharmacy' => 'bg-teal-50 text-teal-800 border-teal-200 dark:bg-teal-950/50 dark:text-teal-300 dark:border-teal-800',
                                    'waiting_billing' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800',
                                    'admitted' => 'bg-indigo-50 text-indigo-800 border-indigo-200 dark:bg-indigo-950/50 dark:text-indigo-300 dark:border-indigo-800',
                                    'discharged' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800',
                                ];
                                $style = $stageStyles[$enc->status] ?? 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700';
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                                <td class="py-3.5 px-5 font-semibold text-slate-900 dark:text-slate-100">
                                    {{ $enc->patient->name ?? 'Unknown Patient' }}
                                </td>
                                <td class="py-3.5 px-5 font-mono text-xs text-blue-700 dark:text-blue-400 font-bold">
                                    {{ $enc->encounter_number }}
                                </td>
                                <td class="py-3.5 px-5 text-xs font-semibold text-slate-600 dark:text-slate-300">
                                    {{ $enc->type }}
                                </td>
                                <td class="py-3.5 px-5">
                                    <span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-bold uppercase border {{ $style }}">
                                        {{ str_replace('_', ' ', $enc->status) }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-5 text-right whitespace-nowrap text-xs font-bold">
                                    @if($enc->status === 'waiting_triage')
                                        <a href="{{ route('triage.create', $enc->id) }}" class="text-sky-700 dark:text-sky-400 hover:underline">Take Vitals &rarr;</a>
                                    @elseif(in_array($enc->status, ['waiting_doctor', 'in_consultation'], true))
                                        <a href="{{ route('doctor.consult', $enc->id) }}" class="text-blue-700 dark:text-blue-400 hover:underline">Open Consult &rarr;</a>
                                    @elseif($enc->status === 'waiting_lab')
                                        <a href="{{ route('lab.index') }}" class="text-purple-700 dark:text-purple-400 hover:underline">Open Lab &rarr;</a>
                                    @elseif($enc->status === 'waiting_pharmacy')
                                        <a href="{{ route('pharmacy.index') }}" class="text-teal-700 dark:text-teal-400 hover:underline">Open Pharmacy &rarr;</a>
                                    @elseif($enc->status === 'waiting_billing')
                                        <a href="{{ route('billing.show', $enc->id) }}" class="text-amber-700 dark:text-amber-400 hover:underline">Open Checkout &rarr;</a>
                                    @elseif($enc->status === 'admitted')
                                        <a href="{{ route('wards.index') }}" class="text-indigo-700 dark:text-indigo-400 hover:underline">View Wards &rarr;</a>
                                    @else
                                        <a href="{{ route('patients.history', $enc->patient_id) }}" class="text-slate-600 dark:text-slate-400 hover:underline">View Chart &rarr;</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-slate-500 dark:text-slate-400">
                                    No patient encounters recorded yet. <a href="{{ route('patients.index') }}" class="text-blue-600 font-semibold hover:underline">Register the first patient</a>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    </div>
</x-app-layout>

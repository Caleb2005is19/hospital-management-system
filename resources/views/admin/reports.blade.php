<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="hms-page-title">Executive Reports &amp; Data Exports</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Live operational analytics and audit-logged CSV downloads for hospital leadership
                </p>
            </div>
            <button type="button" onclick="window.print()" class="hms-btn-secondary no-print">
                <x-icon name="printer" class="w-4 h-4" />
                Print Executive Summary
            </button>
        </div>
    </x-slot>

    <div class="space-y-6">
        <!-- Headline Metrics -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="hms-card p-5"><span class="text-xs font-semibold uppercase text-slate-500">Collected Revenue</span><p class="text-2xl font-bold text-[#2E7D32] dark:text-emerald-400 mt-1 tabular-nums">KES {{ number_format($metrics['total_revenue'], 2) }}</p></div>
            <div class="hms-card p-5"><span class="text-xs font-semibold uppercase text-slate-500">Outstanding Invoices</span><p class="text-2xl font-bold text-[#B26A00] dark:text-amber-400 mt-1 tabular-nums">KES {{ number_format($metrics['outstanding_invoices'], 2) }}</p></div>
            <div class="hms-card p-5"><span class="text-xs font-semibold uppercase text-slate-500">Pharmacy Stock Value</span><p class="text-2xl font-bold text-[#1976D2] dark:text-[#64B5F6] mt-1 tabular-nums">KES {{ number_format($metrics['inventory_value'], 2) }}</p></div>
            <div class="hms-card p-5"><span class="text-xs font-semibold uppercase text-slate-500">Clinical Throughput</span><p class="text-2xl font-bold mt-1 tabular-nums">{{ $metrics['total_encounters'] }} <span class="text-xs font-normal text-slate-500">visits</span></p></div>
        </div>

        <!-- One-Click CSV Exports -->
        <section class="hms-card p-5 space-y-3 no-print">
            <div>
                <h2 class="hms-section-title text-base">Safe CSV Data Exports</h2>
                <p class="text-xs text-slate-500">Formula-safe exports; every download is logged in the Security &amp; Audit Center</p>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                @foreach([
                    ['key' => 'patients', 'label' => 'Patients Roster'],
                    ['key' => 'encounters', 'label' => 'Encounters Log'],
                    ['key' => 'invoices', 'label' => 'Invoices & Revenue'],
                    ['key' => 'staff', 'label' => 'Staff Directory'],
                    ['key' => 'audit-logs', 'label' => 'Audit Logs'],
                ] as $exp)
                    <a href="{{ route('admin.reports.export', $exp['key']) }}" class="hms-subcard p-3.5 hover:border-[#1976D2] transition flex items-center justify-between gap-2 text-xs font-semibold text-slate-800 dark:text-slate-100">
                        <span>{{ $exp['label'] }}</span>
                        <x-icon name="file-text" class="w-4 h-4 text-[#1976D2] dark:text-[#26C6DA] shrink-0" />
                    </a>
                @endforeach
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Revenue by Payment Method -->
            <section class="hms-card overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-[#24324B]"><h2 class="hms-section-title text-base">Revenue by Payment Tender</h2></div>
                <div class="p-5 space-y-3">
                    @php $maxRev = max(1, (float) $revenueByMethod->max('total')); @endphp
                    @forelse($revenueByMethod as $row)
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-semibold">{{ $row->payment_method }} <span class="text-slate-500">({{ $row->tx_count }} tx)</span></span>
                                <strong class="font-mono tabular-nums">KES {{ number_format((float) $row->total, 2) }}</strong>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-slate-100 dark:bg-[#17233B] overflow-hidden"><div class="h-full rounded-full bg-[#009688]" style="width: {{ max(4, round(((float) $row->total / $maxRev) * 100)) }}%"></div></div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500 text-center py-6">No completed payments yet.</p>
                    @endforelse
                </div>
            </section>

            <!-- Encounters by Type -->
            <section class="hms-card overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-[#24324B]"><h2 class="hms-section-title text-base">Encounters by Visit Type</h2></div>
                <div class="p-5 grid grid-cols-3 gap-3 text-center">
                    @foreach(['OPD' => 'Outpatient', 'ER' => 'Emergency', 'IPD' => 'Inpatient'] as $type => $label)
                        <div class="hms-subcard p-4">
                            <span class="text-[11px] font-bold uppercase text-slate-500 block">{{ $label }}</span>
                            <strong class="text-2xl font-bold text-[#1976D2] dark:text-[#64B5F6] mt-1 block tabular-nums">{{ $encountersByType->get($type, 0) }}</strong>
                        </div>
                    @endforeach
                </div>
            </section>

            <!-- Ward Capacity Summary -->
            <section class="hms-card overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-[#24324B]"><h2 class="hms-section-title text-base">Inpatient Ward Utilization</h2></div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead><tr><th class="hms-th">Ward</th><th class="hms-th text-center">Occupied</th><th class="hms-th text-center">Ready</th><th class="hms-th text-center">Cleaning</th></tr></thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                            @forelse($wards as $w)
                                <tr><td class="hms-td font-semibold">{{ $w->name }}</td><td class="hms-td text-center tabular-nums">{{ $w->occupied_beds_count }}/{{ $w->beds_count }}</td><td class="hms-td text-center tabular-nums text-[#2E7D32] dark:text-emerald-400 font-semibold">{{ $w->available_beds_count }}</td><td class="hms-td text-center tabular-nums text-[#B26A00] dark:text-amber-400">{{ $w->cleaning_beds_count }}</td></tr>
                            @empty
                                <tr><td colspan="4" class="py-8 text-center text-sm text-slate-500">No wards configured.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Top Prescribed Medications -->
            <section class="hms-card overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-[#24324B]"><h2 class="hms-section-title text-base">Top Prescribed Medications</h2></div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead><tr><th class="hms-th">Medication</th><th class="hms-th text-right">Orders</th><th class="hms-th text-right">Total Units</th></tr></thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                            @forelse($topMedications as $med)
                                <tr><td class="hms-td font-semibold">{{ $med->drug->item_name ?? 'Item #' . $med->inventory_id }}</td><td class="hms-td text-right tabular-nums">{{ $med->rx_count }}</td><td class="hms-td text-right font-mono font-semibold tabular-nums">{{ $med->total_qty }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="py-8 text-center text-sm text-slate-500">No prescriptions recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>

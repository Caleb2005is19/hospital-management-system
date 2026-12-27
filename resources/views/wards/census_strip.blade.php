<!-- Live Ward Census KPI Strip -->
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
    <div class="hms-card p-4">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Bed Occupancy</span>
        <div class="flex items-baseline gap-1.5 mt-1">
            <span class="text-2xl font-bold text-slate-900 dark:text-white tabular-nums">{{ $occupancyRate ?? 0 }}%</span>
            <span class="text-xs font-medium text-slate-500 tabular-nums">{{ $occupiedBedsCount ?? 0 }}/{{ $totalBedsCount ?? 0 }}</span>
        </div>
        <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-[#17233B] mt-2 overflow-hidden" aria-hidden="true">
            <div class="h-full rounded-full {{ ($occupancyRate ?? 0) >= 85 ? 'bg-[#D32F2F]' : (($occupancyRate ?? 0) >= 65 ? 'bg-[#ED9C24]' : 'bg-[#1976D2]') }}" style="width: {{ min(100, (float) ($occupancyRate ?? 0)) }}%"></div>
        </div>
    </div>

    <div class="hms-card p-4">
        <span class="text-[11px] font-bold uppercase tracking-wider text-[#2E7D32] dark:text-emerald-400">Clean &amp; Ready</span>
        <div class="flex items-baseline gap-1.5 mt-1">
            <span class="text-2xl font-bold text-[#2E7D32] dark:text-emerald-400 tabular-nums">{{ $availableBedsCount ?? 0 }}</span>
            <span class="text-xs text-slate-500">vacant</span>
        </div>
        <p class="text-[11px] text-slate-500 mt-1">Ready for admission</p>
    </div>

    <div class="hms-card p-4">
        <span class="text-[11px] font-bold uppercase tracking-wider text-[#B26A00] dark:text-amber-400">Turnaround</span>
        <div class="flex items-baseline gap-1.5 mt-1">
            <span class="text-2xl font-bold text-[#B26A00] dark:text-amber-400 tabular-nums">{{ $cleaningBedsCount ?? 0 }}</span>
            <span class="text-xs text-slate-500">beds</span>
        </div>
        <p class="text-[11px] text-slate-500 mt-1">Awaiting cleaning</p>
    </div>

    <div class="hms-card p-4">
        <span class="text-[11px] font-bold uppercase tracking-wider text-[#1976D2] dark:text-[#64B5F6]">Inpatients</span>
        <div class="flex items-baseline gap-1.5 mt-1">
            <span class="text-2xl font-bold text-[#1976D2] dark:text-[#64B5F6] tabular-nums">{{ $activeInpatientsCount ?? 0 }}</span>
            <span class="text-xs text-slate-500">on ward</span>
        </div>
        <p class="text-[11px] text-slate-500 mt-1">Active admissions</p>
    </div>

    <div class="hms-card p-4 {{ (($highEwsCount ?? 0) + ($mediumEwsCount ?? 0)) > 0 ? 'border-red-300 dark:border-red-800' : '' }}">
        <span class="text-[11px] font-bold uppercase tracking-wider text-[#D32F2F] dark:text-red-400">EWS Alerts</span>
        <div class="flex items-baseline gap-1.5 mt-1">
            <span class="text-2xl font-bold {{ ($highEwsCount ?? 0) > 0 ? 'text-[#D32F2F] dark:text-red-400' : 'text-slate-900 dark:text-white' }} tabular-nums">{{ ($highEwsCount ?? 0) + ($mediumEwsCount ?? 0) }}</span>
            <span class="text-xs text-slate-500">flagged</span>
        </div>
        <p class="text-[11px] text-slate-500 mt-1 tabular-nums">{{ $highEwsCount ?? 0 }} high &bull; {{ $mediumEwsCount ?? 0 }} med</p>
    </div>

    <div class="hms-card p-4">
        <span class="text-[11px] font-bold uppercase tracking-wider text-[#009688] dark:text-[#26C6DA]">Admitted Today</span>
        <div class="flex items-baseline gap-1.5 mt-1">
            <span class="text-2xl font-bold text-[#009688] dark:text-[#26C6DA] tabular-nums">{{ $todayAdmissionsCount ?? 0 }}</span>
            <span class="text-xs text-slate-500">new</span>
        </div>
        <p class="text-[11px] text-slate-500 mt-1">Current shift intake</p>
    </div>
</div>

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <a href="{{ route('wards.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6] hover:underline mb-1">
                    <x-icon name="arrow-left" class="w-3.5 h-3.5" />
                    Back to Ward Bed Board
                </a>
                <h1 class="hms-page-title">SBAR Shift Handover Board</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Acuity-sorted inpatient summary highlighting EWS escalations, pending labs, active meds, and nursing notes
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 no-print">
                <button type="button" onclick="window.print()" class="hms-btn-secondary">
                    <x-icon name="printer" class="w-4 h-4" />
                    Print Handover
                </button>
                <form method="POST" action="{{ route('wards.handover.takeover') }}">
                    @csrf
                    <button type="submit" class="hms-btn-teal">
                        <x-icon name="check-circle" class="w-4 h-4" />
                        Accept Shift as {{ auth()->user()->name }}
                    </button>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="space-y-5">
        @if(session('success'))
            <div role="status" class="hms-alert-success">
                <x-icon name="check-circle" class="w-4 h-4 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @forelse($admissions as $adm)
                @php
                    $v = $adm->vitals->first();
                    $ews = $v?->earlyWarning();
                    $isAlert = $ews && in_array($ews['level'], ['high', 'medium'], true);
                    $latestNote = $adm->nursingAssessments->first();
                    $latestSoap = $adm->wardNotes->first();
                    $intake = (int) $adm->nursingAssessments->sum('fluid_intake_ml');
                    $output = (int) $adm->nursingAssessments->sum('fluid_output_ml');
                    $net = $intake - $output;
                @endphp
                <article class="hms-card p-5 space-y-4 {{ $isAlert ? 'border-l-4 border-l-[#D32F2F] dark:border-l-red-500' : 'border-l-4 border-l-[#1976D2] dark:border-l-[#26C6DA]' }}">
                    <!-- S: Situation -->
                    <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100 dark:border-[#1C2A42]">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ $adm->patient->name ?? 'Patient' }}</h2>
                                <span class="font-mono text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6]">{{ $adm->bed->bed_number ?? '-' }}</span>
                                <span class="hms-badge-neutral text-[10px]">{{ $adm->lengthOfStayLabel() }}</span>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                {{ $adm->bed->ward->name ?? 'Ward' }} &bull; {{ $adm->admission_reason ?: 'Under observation' }}
                            </p>
                        </div>

                        @if($ews)
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border shrink-0 {{ $ews['badge'] }}">
                                EWS {{ $ews['score'] }}
                            </span>
                        @else
                            <span class="hms-badge-neutral text-[10px]">Needs Obs</span>
                        @endif
                    </div>

                    <!-- B: Background -->
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                        <span><strong>MO:</strong> {{ $adm->doctor->name ?? 'Unassigned' }}</span>
                        <span><strong>Nurse:</strong> {{ $adm->nurseInCharge->name ?? 'Ward Pool' }}</span>
                        @if($adm->patient?->allergies)
                            <span class="hms-badge-danger text-[10px]">
                                <x-icon name="alert-triangle" class="w-3 h-3" />
                                Allergy: {{ $adm->patient->allergies }}
                            </span>
                        @endif
                    </div>

                    <!-- A: Assessment (Latest Observations + Fluid Balance) -->
                    <div class="grid grid-cols-5 gap-2 text-center text-xs">
                        <div class="hms-subcard p-2">
                            <span class="block text-[10px] font-semibold uppercase text-slate-500">Temp</span>
                            <strong class="tabular-nums {{ ($v && $v->temperature >= 38) ? 'text-[#D32F2F] dark:text-red-400' : 'text-slate-900 dark:text-white' }}">{{ $v->temperature ?? '-' }}°C</strong>
                        </div>
                        <div class="hms-subcard p-2">
                            <span class="block text-[10px] font-semibold uppercase text-slate-500">BP</span>
                            <strong class="tabular-nums text-slate-900 dark:text-white">{{ ($v && $v->systolic_bp) ? $v->systolic_bp . '/' . $v->diastolic_bp : '-' }}</strong>
                        </div>
                        <div class="hms-subcard p-2">
                            <span class="block text-[10px] font-semibold uppercase text-slate-500">Pulse</span>
                            <strong class="tabular-nums text-slate-900 dark:text-white">{{ $v->pulse_rate ?? '-' }}</strong>
                        </div>
                        <div class="hms-subcard p-2">
                            <span class="block text-[10px] font-semibold uppercase text-slate-500">SpO2</span>
                            <strong class="tabular-nums {{ ($v && $v->spo2 && $v->spo2 < 94) ? 'text-[#D32F2F] dark:text-red-400' : 'text-[#1976D2] dark:text-[#26C6DA]' }}">{{ ($v && $v->spo2) ? $v->spo2 . '%' : '-' }}</strong>
                        </div>
                        <div class="hms-subcard p-2">
                            <span class="block text-[10px] font-semibold uppercase text-slate-500">I/O Net</span>
                            <strong class="tabular-nums {{ $net >= 0 ? 'text-[#009688] dark:text-teal-400' : 'text-[#D32F2F] dark:text-red-400' }}">{{ $net >= 0 ? '+' : '' }}{{ $net }}</strong>
                        </div>
                    </div>

                    <!-- R: Recommendations (Meds, Pending Labs, Handover Note) -->
                    <div class="space-y-2 text-xs">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Active Medications ({{ $adm->medications->count() }})</span>
                            <div class="mt-1 flex flex-wrap gap-1.5">
                                @forelse($adm->medications as $m)
                                    <span class="hms-badge-teal text-[10px]">{{ $m->drug_name }} &bull; {{ $m->dosage }} {{ $m->route }}</span>
                                @empty
                                    <span class="text-slate-500 italic">No active orders</span>
                                @endforelse
                            </div>
                        </div>

                        @if($adm->labRequests->count() > 0)
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Pending Labs ({{ $adm->labRequests->count() }})</span>
                                <div class="mt-1 flex flex-wrap gap-1.5">
                                    @foreach($adm->labRequests as $l)
                                        <span class="{{ $l->priority === 'stat' ? 'hms-badge-danger' : 'hms-badge-warning' }} text-[10px]">
                                            {{ strtoupper($l->priority) }}: {{ $l->test_name }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if($latestNote?->shift_handover_notes || $latestSoap?->plan)
                            <div class="p-2.5 rounded-xl bg-[#EEF6FE] dark:bg-blue-950/30 border border-blue-200/80 dark:border-blue-800/60 text-slate-700 dark:text-slate-200">
                                <strong>Action / Plan:</strong> {{ $latestNote?->shift_handover_notes ?: $latestSoap?->plan }}
                            </div>
                        @endif
                    </div>

                    <div class="pt-2 border-t border-slate-100 dark:border-[#1C2A42] flex justify-end no-print">
                        <a href="{{ route('wards.chart', $adm->id) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6] hover:underline">
                            Open Bedside Chart
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </div>
                </article>
            @empty
                <div class="lg:col-span-2 hms-card p-12 text-center space-y-2">
                    <x-icon name="bed-double" class="w-8 h-8 text-slate-400 mx-auto" />
                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">No active inpatients on ward</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">All inpatient beds are currently vacant.</p>
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>

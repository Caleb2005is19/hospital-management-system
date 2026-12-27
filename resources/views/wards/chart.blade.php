@php
    $patient = $admission->patient;
    $latestVital = $admission->vitals->first();
    $ews = $latestVital?->earlyWarning();
    $activeMeds = $admission->medications->where('status', 'active');
    $stoppedMeds = $admission->medications->where('status', '!=', 'active');
    $pendingLabs = $admission->labRequests->where('status', '!=', 'completed');
    $latestSoap = $admission->wardNotes->first();
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                    <a href="{{ route('wards.index') }}" class="inline-flex items-center gap-1 text-[#1976D2] dark:text-[#64B5F6] hover:underline">
                        <x-icon name="arrow-left" class="w-3.5 h-3.5" /> Ward Bed Board
                    </a>
                    <span class="text-slate-400">/</span>
                    <span class="text-slate-600 dark:text-slate-300">{{ $admission->bed->ward->name ?? 'Ward' }} &bull; Bed {{ $admission->bed->bed_number ?? '-' }}</span>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="hms-page-title">{{ $patient->name ?? 'Patient' }}</h1>
                    <span class="hms-badge-blue font-mono">{{ $patient->patient_number ?? 'PT-#' . $patient?->id }}</span>
                    <span class="{{ $admission->status === 'admitted' ? 'hms-badge-success' : 'hms-badge-neutral' }} uppercase text-[10px]">
                        {{ $admission->status }} &bull; {{ $admission->lengthOfStayLabel() }}
                    </span>
                    @if($ews)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $ews['badge'] }}">
                            EWS {{ $ews['score'] }}: {{ $ews['label'] }}
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 no-print">
                <button type="button" onclick="window.print()" class="hms-btn-secondary">
                    <x-icon name="printer" class="w-4 h-4" /> Print
                </button>
                @if($admission->status === 'admitted')
                    <button type="button" @click="$dispatch('open-chart-transfer')" class="hms-btn-secondary">Transfer Bed</button>
                    <button type="button" @click="$dispatch('open-chart-discharge')" class="hms-btn-danger">Discharge</button>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="space-y-5"
         x-data="{
            tab: 'overview',
            vitalModal: false,
            soapModal: false,
            medModal: false,
            careModal: false,
            labModal: false,
            labResultModal: false,
            labResultAction: '',
            labResultName: '',
            omitModal: false,
            omitAction: '',
            omitDrugName: '',
            omitStatus: 'omitted',
            transferModal: false,
            transferAdmissionId: {{ $admission->id }},
            transferPatientName: {{ \Illuminate\Support\Js::from($patient->name ?? 'Patient') }},
            dischargeModal: false,
         }"
         @open-chart-transfer.window="transferModal = true"
         @open-chart-discharge.window="dischargeModal = true">

        @if(session('success'))
            <div role="status" class="hms-alert-success">
                <x-icon name="check-circle" class="w-4 h-4 shrink-0" /><span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error') || $errors->any())
            <div role="alert" class="hms-alert-error">
                <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" /><span>{{ session('error') ?? $errors->first() }}</span>
            </div>
        @endif

        @if($patient?->allergies)
            <div role="alert" class="hms-alert-error font-bold">
                <x-icon name="alert-triangle" class="w-5 h-5 shrink-0" />
                <span>ALLERGY ALERT: {{ $patient->allergies }}</span>
            </div>
        @endif

        <!-- Bedside Patient Metadata + Action Bar -->
        <div class="hms-card p-5 space-y-4">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                <div>
                    <span class="text-slate-500 font-bold uppercase text-[10px] tracking-wider block">Demographics</span>
                    <p class="font-bold text-slate-900 dark:text-white text-sm mt-0.5">{{ ucfirst($patient->gender ?? 'N/A') }}@if($patient?->dob) &bull; {{ \Carbon\Carbon::parse($patient->dob)->age }} yrs @endif</p>
                    <span class="text-slate-500 font-mono">{{ $patient->phone ?? 'No phone' }}</span>
                </div>
                <div>
                    <span class="text-slate-500 font-bold uppercase text-[10px] tracking-wider block">Admitting Diagnosis</span>
                    <p class="font-bold text-slate-900 dark:text-white text-sm mt-0.5">{{ $admission->admission_reason ?: 'Inpatient Observation' }}</p>
                    <span class="text-slate-500 capitalize">{{ $admission->admission_type ?? 'emergency' }} admission</span>
                </div>
                <div>
                    <span class="text-slate-500 font-bold uppercase text-[10px] tracking-wider block">Admitted</span>
                    <p class="font-bold text-slate-900 dark:text-white text-sm mt-0.5">{{ $admission->admission_date->format('d M Y, H:i') }}</p>
                    <span class="text-slate-500 font-mono">{{ $admission->admission_number ?? 'ADM-#' . $admission->id }}</span>
                </div>
                <div>
                    <span class="text-slate-500 font-bold uppercase text-[10px] tracking-wider block">Care Team</span>
                    <p class="font-bold text-slate-900 dark:text-white text-sm mt-0.5">MO: {{ $admission->doctor->name ?? 'Unassigned' }}</p>
                    <span class="text-slate-500">Nurse: {{ $admission->nurseInCharge->name ?? 'Ward pool' }}</span>
                </div>
            </div>

            <div class="pt-3.5 border-t border-slate-100 dark:border-[#1C2A42] flex flex-wrap gap-2 no-print">
                <button type="button" @click="vitalModal = true" class="hms-btn-primary"><x-icon name="heart-pulse" class="w-3.5 h-3.5" /> Record Obs (TPR)</button>
                <button type="button" @click="medModal = true" class="hms-btn-teal"><x-icon name="pill" class="w-3.5 h-3.5" /> Chart Medication</button>
                <button type="button" @click="soapModal = true" class="hms-btn-secondary"><x-icon name="clipboard-list" class="w-3.5 h-3.5" /> Ward Round (SOAP)</button>
                <button type="button" @click="careModal = true" class="hms-btn-secondary"><x-icon name="droplets" class="w-3.5 h-3.5" /> Nursing Care &amp; I/O</button>
                <button type="button" @click="labModal = true" class="hms-btn-secondary"><x-icon name="flask-conical" class="w-3.5 h-3.5" /> Order Lab</button>
            </div>
        </div>

        <!-- Tabs -->
        <div class="border-b border-slate-200 dark:border-[#24324B] flex gap-1 overflow-x-auto hms-scroll text-xs font-semibold no-print" role="tablist">
            @foreach([
                ['id' => 'overview', 'label' => 'Overview'],
                ['id' => 'vitals', 'label' => 'Obs & EWS (' . $admission->vitals->count() . ')'],
                ['id' => 'mar', 'label' => 'Treatment Sheet / MAR (' . $activeMeds->count() . ')'],
                ['id' => 'soap', 'label' => 'Ward Rounds (' . $admission->wardNotes->count() . ')'],
                ['id' => 'nursing', 'label' => 'Nursing & I/O (' . $admission->nursingAssessments->count() . ')'],
                ['id' => 'labs', 'label' => 'Lab Requests (' . $admission->labRequests->count() . ')'],
                ['id' => 'history', 'label' => 'Bed History (' . $admission->bedMovements->count() . ')'],
            ] as $ct)
                <button type="button" role="tab" :aria-selected="(tab === '{{ $ct['id'] }}').toString()" @click="tab = '{{ $ct['id'] }}'"
                        :class="tab === '{{ $ct['id'] }}' ? 'border-[#1976D2] dark:border-[#26C6DA] text-[#1565C0] dark:text-[#64B5F6] bg-[#E3F2FD]/60 dark:bg-blue-950/30' : 'border-transparent text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                        class="px-4 py-2.5 border-b-2 whitespace-nowrap rounded-t-lg transition">{{ $ct['label'] }}</button>
            @endforeach
        </div>

        <!-- TAB: OVERVIEW -->
        <div x-show="tab === 'overview'" class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="lg:col-span-2 space-y-5">
                <section class="hms-card p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="hms-section-title text-sm">Latest Bedside Observations</h2>
                            <p class="text-xs text-slate-500">{{ $latestVital ? 'Logged ' . $latestVital->recorded_at->diffForHumans() . ' by ' . ($latestVital->recordedBy->name ?? 'Staff') : 'No observations recorded yet' }}</p>
                        </div>
                        <button type="button" @click="vitalModal = true" class="text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6] hover:underline no-print">+ Record Obs</button>
                    </div>
                    @if($latestVital)
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2.5 text-center">
                            <div class="hms-subcard p-3"><span class="text-[10px] font-bold uppercase text-slate-500 block">Temp</span><strong class="text-lg font-bold tabular-nums {{ $latestVital->temperature >= 38 ? 'text-[#D32F2F]' : 'text-slate-900 dark:text-white' }}">{{ $latestVital->temperature ?? '—' }}°C</strong></div>
                            <div class="hms-subcard p-3"><span class="text-[10px] font-bold uppercase text-slate-500 block">BP</span><strong class="text-lg font-bold tabular-nums {{ ($latestVital->systolic_bp && $latestVital->systolic_bp <= 90) ? 'text-[#D32F2F]' : 'text-slate-900 dark:text-white' }}">{{ $latestVital->systolic_bp ? $latestVital->systolic_bp . '/' . $latestVital->diastolic_bp : '—' }}</strong></div>
                            <div class="hms-subcard p-3"><span class="text-[10px] font-bold uppercase text-slate-500 block">Pulse</span><strong class="text-lg font-bold tabular-nums">{{ $latestVital->pulse_rate ?? '—' }}</strong></div>
                            <div class="hms-subcard p-3"><span class="text-[10px] font-bold uppercase text-slate-500 block">RR</span><strong class="text-lg font-bold tabular-nums">{{ $latestVital->respiratory_rate ?? '—' }}</strong></div>
                            <div class="hms-subcard p-3"><span class="text-[10px] font-bold uppercase text-slate-500 block">SpO2</span><strong class="text-lg font-bold tabular-nums {{ ($latestVital->spo2 && $latestVital->spo2 < 94) ? 'text-[#D32F2F]' : 'text-[#1976D2] dark:text-[#26C6DA]' }}">{{ $latestVital->spo2 ? $latestVital->spo2 . '%' : '—' }}</strong></div>
                            <div class="hms-subcard p-3"><span class="text-[10px] font-bold uppercase text-slate-500 block">Pain</span><strong class="text-lg font-bold tabular-nums">{{ $latestVital->pain_score !== null ? $latestVital->pain_score . '/10' : '—' }}</strong></div>
                        </div>
                        @if($ews && count($ews['flags']) > 0)
                            <div class="p-3 rounded-xl border text-xs font-semibold {{ $ews['badge'] }}">
                                <strong>Clinical Triggers (EWS {{ $ews['score'] }}):</strong> {{ implode(' • ', $ews['flags']) }} &mdash; {{ $ews['label'] }}
                            </div>
                        @endif
                    @else
                        <p class="hms-subcard p-6 text-center text-sm text-slate-500">Click <strong>Record Obs (TPR)</strong> to log baseline admission vitals.</p>
                    @endif
                </section>

                <section class="hms-card p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="hms-section-title text-sm">Latest Ward Round Plan</h2>
                        <button type="button" @click="tab = 'soap'" class="text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6] hover:underline">All SOAP notes</button>
                    </div>
                    @if($latestSoap)
                        <p class="text-xs text-slate-500">By <strong class="text-slate-800 dark:text-slate-200">{{ $latestSoap->clinician->name ?? 'Clinician' }}</strong> &bull; {{ $latestSoap->rounded_at->format('d M Y, H:i') }}</p>
                        @if($latestSoap->assessment)<p class="text-sm"><strong>Assessment:</strong> {{ $latestSoap->assessment }}</p>@endif
                        @if($latestSoap->plan)<div class="p-3 rounded-xl bg-[#E3F2FD] dark:bg-blue-950/30 border border-[#BBDEFB] dark:border-blue-800 text-sm"><strong>Plan:</strong> {{ $latestSoap->plan }}</div>@endif
                    @else
                        <p class="text-sm text-slate-500 italic">No clinician ward round notes yet.</p>
                    @endif
                </section>
            </div>

            <div class="space-y-5">
                <section class="hms-card p-5 space-y-3">
                    <h2 class="hms-section-title text-sm">Cumulative Fluid Balance</h2>
                    <div class="grid grid-cols-3 gap-2 text-center text-xs">
                        <div class="hms-subcard p-2.5"><span class="block text-[10px] font-bold uppercase text-[#2E7D32] dark:text-emerald-400">In</span><strong class="font-mono tabular-nums">{{ $totalIntake }} mL</strong></div>
                        <div class="hms-subcard p-2.5"><span class="block text-[10px] font-bold uppercase text-[#B26A00] dark:text-amber-400">Out</span><strong class="font-mono tabular-nums">{{ $totalOutput }} mL</strong></div>
                        <div class="hms-subcard p-2.5"><span class="block text-[10px] font-bold uppercase text-slate-500">Net</span><strong class="font-mono tabular-nums {{ $netFluidBalance >= 0 ? 'text-[#009688] dark:text-[#26C6DA]' : 'text-[#D32F2F] dark:text-red-400' }}">{{ $netFluidBalance >= 0 ? '+' : '' }}{{ $netFluidBalance }}</strong></div>
                    </div>
                </section>

                <section class="hms-card p-5 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <h2 class="hms-section-title text-sm">Active Meds ({{ $activeMeds->count() }})</h2>
                        <button type="button" @click="tab = 'mar'" class="text-xs font-semibold text-[#009688] dark:text-[#26C6DA] hover:underline">Open MAR</button>
                    </div>
                    @forelse($activeMeds->take(5) as $m)
                        <div class="hms-subcard p-2.5 text-xs"><strong class="block">{{ $m->drug_name }}</strong><span class="text-slate-500">{{ $m->dosage }} &bull; {{ $m->route }} &bull; {{ $m->frequency }}</span></div>
                    @empty
                        <p class="text-xs text-slate-500 italic">No active inpatient medications.</p>
                    @endforelse
                </section>

                <section class="hms-card p-5 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <h2 class="hms-section-title text-sm">Pending Labs ({{ $pendingLabs->count() }})</h2>
                        <button type="button" @click="tab = 'labs'" class="text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6] hover:underline">View Labs</button>
                    </div>
                    @forelse($pendingLabs->take(4) as $l)
                        <div class="hms-subcard px-3 py-2 text-xs flex justify-between items-center gap-2"><span class="truncate font-semibold">{{ $l->test_name }}</span><span class="hms-badge-warning text-[10px] uppercase">{{ $l->priority }}</span></div>
                    @empty
                        <p class="text-xs text-slate-500 italic">No pending lab requests.</p>
                    @endforelse
                </section>
            </div>
        </div>

        <!-- TAB: OBS & EWS -->
        <div x-show="tab === 'vitals'" x-cloak class="hms-card overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-[#24324B] flex items-center justify-between">
                <div><h2 class="hms-section-title text-sm">Observation Chart (TPR, BP, SpO2 &amp; NEWS2 EWS)</h2></div>
                <button type="button" @click="vitalModal = true" class="hms-btn-primary py-1.5 px-3 no-print">+ Record Obs</button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead><tr><th class="hms-th">Date / Time</th><th class="hms-th">Temp</th><th class="hms-th">BP</th><th class="hms-th">Pulse</th><th class="hms-th">RR</th><th class="hms-th">SpO2</th><th class="hms-th">Pain</th><th class="hms-th">EWS</th><th class="hms-th">By</th></tr></thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($admission->vitals as $v)
                            @php $rowEws = $v->earlyWarning(); @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70">
                                <td class="hms-td text-xs whitespace-nowrap"><span class="font-semibold block">{{ $v->recorded_at->format('d M, H:i') }}</span>@if($v->nurse_notes)<span class="text-slate-500 italic">{{ $v->nurse_notes }}</span>@endif</td>
                                <td class="hms-td text-xs font-bold tabular-nums {{ $v->temperature >= 38 ? 'text-[#D32F2F]' : '' }}">{{ $v->temperature ? $v->temperature . '°C' : '—' }}</td>
                                <td class="hms-td text-xs font-bold tabular-nums">{{ $v->systolic_bp ? $v->systolic_bp . '/' . $v->diastolic_bp : '—' }}</td>
                                <td class="hms-td text-xs tabular-nums">{{ $v->pulse_rate ?? '—' }}</td>
                                <td class="hms-td text-xs tabular-nums">{{ $v->respiratory_rate ?? '—' }}</td>
                                <td class="hms-td text-xs font-bold tabular-nums {{ ($v->spo2 && $v->spo2 < 94) ? 'text-[#D32F2F]' : '' }}">{{ $v->spo2 ? $v->spo2 . '%' : '—' }}</td>
                                <td class="hms-td text-xs tabular-nums">{{ $v->pain_score !== null ? $v->pain_score . '/10' : '—' }}</td>
                                <td class="hms-td"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $rowEws['badge'] }}">{{ $rowEws['score'] }}</span></td>
                                <td class="hms-td text-xs text-slate-500">{{ $v->recordedBy->name ?? 'Staff' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="p-10 text-center text-sm text-slate-500">No observations logged yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB: MAR -->
        <div x-show="tab === 'mar'" x-cloak class="space-y-4">
            <div class="hms-card overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-[#24324B] flex items-center justify-between">
                    <h2 class="hms-section-title text-sm">Treatment Sheet (MAR)</h2>
                    <button type="button" @click="medModal = true" class="hms-btn-teal py-1.5 px-3 no-print">+ Chart Drug</button>
                </div>
                <div class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                    @forelse($activeMeds as $m)
                        @php $lastAdmin = $m->administrations->first(); @endphp
                        <div class="p-5 space-y-3" x-data="{ showLog: false }">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ $m->drug_name }}</h3>
                                        <span class="hms-badge-teal text-[10px]">{{ $m->dosage }} &bull; {{ $m->route }} &bull; {{ $m->frequency }}</span>
                                    </div>
                                    <p class="text-xs text-slate-500">Started {{ $m->start_time->format('d M, H:i') }} by {{ $m->prescriber->name ?? 'Clinician' }}@if($m->special_instructions) &bull; <span class="text-[#B26A00] dark:text-amber-400 font-semibold">{{ $m->special_instructions }}</span>@endif</p>
                                    @if($lastAdmin)
                                        <p class="text-[11px] font-semibold {{ $lastAdmin->status === 'given' ? 'text-[#2E7D32] dark:text-emerald-400' : 'text-[#B26A00] dark:text-amber-400' }}">
                                            Last dose: {{ ucfirst($lastAdmin->status) }} by {{ $lastAdmin->nurse->name ?? 'Nurse' }} ({{ ($lastAdmin->administered_time ?? $lastAdmin->scheduled_time)->format('d M, H:i') }})@if($lastAdmin->omission_reason) &mdash; "{{ $lastAdmin->omission_reason }}"@endif
                                        </p>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5 shrink-0 no-print">
                                    <form method="POST" action="{{ route('wards.meds.administer', $m->id) }}">@csrf<input type="hidden" name="status" value="given"><button type="submit" class="hms-btn-teal py-1.5 px-3">Sign Given</button></form>
                                    <button type="button" @click="omitModal = true; omitAction = {{ \Illuminate\Support\Js::from(route('wards.meds.administer', $m->id)) }}; omitDrugName = {{ \Illuminate\Support\Js::from($m->drug_name) }}; omitStatus = 'omitted'" class="hms-btn-secondary py-1.5 px-3">Omit / Refused</button>
                                    @if($m->administrations->count() > 0)<button type="button" @click="showLog = !showLog" class="hms-btn-secondary py-1.5 px-2.5">Log ({{ $m->administrations->count() }})</button>@endif
                                    <form method="POST" action="{{ route('wards.meds.discontinue', $m->id) }}">@csrf<button type="submit" class="hms-btn-danger-soft py-1.5 px-2.5">Stop Rx</button></form>
                                </div>
                            </div>
                            @if($m->administrations->count() > 0)
                                <div x-show="showLog" x-cloak class="hms-subcard p-3 space-y-1.5 text-xs">
                                    @foreach($m->administrations as $log)
                                        <div class="flex justify-between gap-2"><span><strong class="uppercase">{{ $log->status }}</strong> by {{ $log->nurse->name ?? 'Nurse' }}@if($log->omission_reason) &mdash; "{{ $log->omission_reason }}"@endif</span><span class="font-mono text-slate-500">{{ ($log->administered_time ?? $log->scheduled_time)->format('d M, H:i') }}</span></div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="p-10 text-center text-sm text-slate-500">No active medications charted.</div>
                    @endforelse
                </div>
            </div>
            @if($stoppedMeds->count() > 0)
                <div class="hms-card p-4 space-y-2">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Discontinued Orders ({{ $stoppedMeds->count() }})</h3>
                    @foreach($stoppedMeds as $sm)
                        <div class="hms-subcard px-3 py-2 flex justify-between text-xs text-slate-500"><span class="line-through font-semibold">{{ $sm->drug_name }} ({{ $sm->dosage }} {{ $sm->route }} {{ $sm->frequency }})</span><span class="font-mono">Stopped {{ $sm->end_time?->format('d M, H:i') ?? '—' }}</span></div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- TAB: SOAP -->
        <div x-show="tab === 'soap'" x-cloak class="space-y-3">
            @forelse($admission->wardNotes as $note)
                <article class="hms-card p-5 space-y-3 text-sm">
                    <div class="flex justify-between border-b border-slate-100 dark:border-[#1C2A42] pb-2"><span class="font-bold text-[#1976D2] dark:text-[#64B5F6]">{{ $note->clinician->name ?? 'Clinician' }}</span><span class="text-xs font-mono text-slate-500">{{ $note->rounded_at->format('d M Y, H:i') }}</span></div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                        <div class="hms-subcard p-3"><span class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Subjective (S)</span>{{ $note->subjective ?: '—' }}</div>
                        <div class="hms-subcard p-3"><span class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Objective (O)</span>{{ $note->objective ?: '—' }}</div>
                        <div class="hms-subcard p-3"><span class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Assessment (A)</span><strong>{{ $note->assessment ?: '—' }}</strong></div>
                        <div class="p-3 rounded-xl bg-[#E3F2FD] dark:bg-blue-950/30 border border-[#BBDEFB] dark:border-blue-800"><span class="block text-[10px] font-bold uppercase text-[#1565C0] dark:text-blue-300 mb-1">Plan (P)</span>{{ $note->plan ?: '—' }}</div>
                    </div>
                </article>
            @empty
                <div class="hms-card p-10 text-center text-sm text-slate-500">No ward round SOAP notes recorded yet.</div>
            @endforelse
        </div>

        <!-- TAB: NURSING & I/O -->
        <div x-show="tab === 'nursing'" x-cloak class="space-y-4">
            <div class="grid grid-cols-3 gap-3 text-center">
                <div class="hms-card p-4"><span class="text-[11px] font-bold uppercase text-[#2E7D32] dark:text-emerald-400 block">Total Fluid In</span><strong class="text-xl font-bold font-mono tabular-nums">{{ $totalIntake }} mL</strong></div>
                <div class="hms-card p-4"><span class="text-[11px] font-bold uppercase text-[#B26A00] dark:text-amber-400 block">Total Fluid Out</span><strong class="text-xl font-bold font-mono tabular-nums">{{ $totalOutput }} mL</strong></div>
                <div class="hms-card p-4"><span class="text-[11px] font-bold uppercase text-slate-500 block">Net Balance</span><strong class="text-xl font-bold font-mono tabular-nums {{ $netFluidBalance >= 0 ? 'text-[#009688] dark:text-[#26C6DA]' : 'text-[#D32F2F] dark:text-red-400' }}">{{ $netFluidBalance >= 0 ? '+' : '' }}{{ $netFluidBalance }} mL</strong></div>
            </div>
            @forelse($admission->nursingAssessments as $n)
                <article class="hms-card p-5 text-xs space-y-3">
                    <div class="flex justify-between border-b border-slate-100 dark:border-[#1C2A42] pb-2"><span class="font-bold text-[#1976D2] dark:text-[#64B5F6]">Nurse: {{ $n->nurse->name ?? 'Staff Nurse' }}</span><span class="font-mono text-slate-500">{{ $n->assessed_at->format('d M Y, H:i') }}</span></div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 hms-subcard p-3">
                        <div><span class="text-slate-500 block">Fluid In</span><strong class="font-mono">{{ $n->fluid_intake_ml !== null ? $n->fluid_intake_ml . ' mL' : '—' }}</strong></div>
                        <div><span class="text-slate-500 block">Fluid Out</span><strong class="font-mono">{{ $n->fluid_output_ml !== null ? $n->fluid_output_ml . ' mL' : '—' }}</strong></div>
                        <div><span class="text-slate-500 block">Morse Fall</span><strong>{{ $n->fall_risk_score ?? '—' }}</strong></div>
                        <div><span class="text-slate-500 block">Braden</span><strong>{{ $n->pressure_ulcer_score ?? '—' }}</strong></div>
                    </div>
                    @if($n->nursing_care_plan)<p><strong>Care Plan:</strong> {{ $n->nursing_care_plan }}</p>@endif
                    @if($n->shift_handover_notes)<p class="p-2.5 rounded-lg bg-[#E3F2FD] dark:bg-blue-950/30 border border-[#BBDEFB] dark:border-blue-800"><strong>Shift Note:</strong> {{ $n->shift_handover_notes }}</p>@endif
                </article>
            @empty
                <div class="hms-card p-10 text-center text-sm text-slate-500">No nursing care entries yet.</div>
            @endforelse
        </div>

        @include('wards.labs_section')
        @include('wards.history_tab')

        <!-- MODALS -->
        <div x-cloak x-show="vitalModal" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm no-print">
            <div @click.away="vitalModal = false" @keydown.escape.window="vitalModal = false" class="w-full max-w-md hms-card p-6 space-y-4 shadow-2xl">
                <div class="flex justify-between pb-3 border-b border-slate-200 dark:border-[#24324B]"><h3 class="text-base font-bold">Record Bedside Observations</h3><button type="button" @click="vitalModal = false" aria-label="Close"><x-icon name="x" class="w-4 h-4" /></button></div>
                <form method="POST" action="{{ route('wards.vitals.store', $admission->id) }}" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="hms-label">Temp (°C)</label><input type="number" step="0.1" name="temperature" class="hms-input"></div>
                        <div><label class="hms-label">Pulse (bpm)</label><input type="number" name="pulse_rate" class="hms-input"></div>
                        <div><label class="hms-label">Systolic BP</label><input type="number" name="systolic_bp" class="hms-input"></div>
                        <div><label class="hms-label">Diastolic BP</label><input type="number" name="diastolic_bp" class="hms-input"></div>
                        <div><label class="hms-label">Resp Rate (/min)</label><input type="number" name="respiratory_rate" class="hms-input"></div>
                        <div><label class="hms-label">SpO2 (%)</label><input type="number" name="spo2" class="hms-input"></div>
                    </div>
                    <div><label class="hms-label">Pain Score (0–10)</label><input type="number" min="0" max="10" name="pain_score" class="hms-input"></div>
                    <div><label class="hms-label">Notes</label><textarea name="nurse_notes" rows="2" class="hms-input"></textarea></div>
                    <div class="flex justify-end gap-2"><button type="button" @click="vitalModal = false" class="hms-btn-secondary">Cancel</button><button type="submit" class="hms-btn-primary">Save &amp; Score EWS</button></div>
                </form>
            </div>
        </div>

        <div x-cloak x-show="soapModal" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm no-print">
            <div @click.away="soapModal = false" @keydown.escape.window="soapModal = false" class="w-full max-w-lg hms-card p-6 space-y-4 shadow-2xl">
                <div class="flex justify-between pb-3 border-b border-slate-200 dark:border-[#24324B]"><h3 class="text-base font-bold">Ward Round Note (SOAP)</h3><button type="button" @click="soapModal = false" aria-label="Close"><x-icon name="x" class="w-4 h-4" /></button></div>
                <form method="POST" action="{{ route('wards.notes.store', $admission->id) }}" class="space-y-3">
                    @csrf
                    <div><label class="hms-label">Subjective</label><textarea name="subjective" rows="2" class="hms-input"></textarea></div>
                    <div><label class="hms-label">Objective</label><textarea name="objective" rows="2" class="hms-input"></textarea></div>
                    <div><label class="hms-label">Assessment</label><input type="text" name="assessment" class="hms-input"></div>
                    <div><label class="hms-label">Plan</label><textarea name="plan" rows="2" class="hms-input"></textarea></div>
                    <div class="flex justify-end gap-2"><button type="button" @click="soapModal = false" class="hms-btn-secondary">Cancel</button><button type="submit" class="hms-btn-primary">Save Note</button></div>
                </form>
            </div>
        </div>

        <div x-cloak x-show="medModal" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm no-print">
            <div @click.away="medModal = false" @keydown.escape.window="medModal = false" class="w-full max-w-md hms-card p-6 space-y-4 shadow-2xl">
                <div class="flex justify-between pb-3 border-b border-slate-200 dark:border-[#24324B]"><h3 class="text-base font-bold">Chart Inpatient Medication</h3><button type="button" @click="medModal = false" aria-label="Close"><x-icon name="x" class="w-4 h-4" /></button></div>
                <form method="POST" action="{{ route('wards.medications.store', $admission->id) }}" class="space-y-3">
                    @csrf
                    <div><label class="hms-label">Drug Name *</label><input type="text" name="drug_name" required list="ward-drug-list" class="hms-input"><datalist id="ward-drug-list">@foreach($availableDrugs as $dName)<option value="{{ $dName }}">@endforeach</datalist></div>
                    <div class="grid grid-cols-3 gap-2">
                        <div><label class="hms-label">Dose *</label><input type="text" name="dosage" required placeholder="1g" class="hms-input"></div>
                        <div><label class="hms-label">Route</label><select name="route" class="hms-select"><option>IV</option><option>PO</option><option>IM</option><option>SC</option><option>Infusion</option><option>Neb</option></select></div>
                        <div><label class="hms-label">Freq</label><select name="frequency" class="hms-select"><option>OD</option><option>BD</option><option>TDS</option><option>QDS</option><option>STAT</option><option>PRN</option></select></div>
                    </div>
                    <div><label class="hms-label">Instructions</label><input type="text" name="special_instructions" class="hms-input"></div>
                    <div class="flex justify-end gap-2"><button type="button" @click="medModal = false" class="hms-btn-secondary">Cancel</button><button type="submit" class="hms-btn-teal">Add to MAR</button></div>
                </form>
            </div>
        </div>

        <div x-cloak x-show="omitModal" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm no-print">
            <div @click.away="omitModal = false" @keydown.escape.window="omitModal = false" class="w-full max-w-sm hms-card p-6 space-y-4 shadow-2xl">
                <div><h3 class="text-base font-bold">Log Non-Administration</h3><p class="text-xs text-slate-500" x-text="omitDrugName"></p></div>
                <form method="POST" :action="omitAction" class="space-y-3">
                    @csrf
                    <div><label class="hms-label">Outcome</label><select name="status" x-model="omitStatus" class="hms-select"><option value="omitted">Omitted</option><option value="refused">Patient Refused</option><option value="delayed">Delayed</option></select></div>
                    <div><label class="hms-label">Reason *</label><input type="text" name="omission_reason" required placeholder="e.g. NPO for theatre" class="hms-input"></div>
                    <div class="flex justify-end gap-2"><button type="button" @click="omitModal = false" class="hms-btn-secondary">Cancel</button><button type="submit" class="hms-btn-primary">Save</button></div>
                </form>
            </div>
        </div>

        <div x-cloak x-show="careModal" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm no-print">
            <div @click.away="careModal = false" @keydown.escape.window="careModal = false" class="w-full max-w-md hms-card p-6 space-y-4 shadow-2xl">
                <div class="flex justify-between pb-3 border-b border-slate-200 dark:border-[#24324B]"><h3 class="text-base font-bold">Nursing Care &amp; Fluid Balance</h3><button type="button" @click="careModal = false" aria-label="Close"><x-icon name="x" class="w-4 h-4" /></button></div>
                <form method="POST" action="{{ route('wards.nursing.store', $admission->id) }}" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="hms-label">Fluid In (mL)</label><input type="number" min="0" name="fluid_intake_ml" class="hms-input"></div>
                        <div><label class="hms-label">Fluid Out (mL)</label><input type="number" min="0" name="fluid_output_ml" class="hms-input"></div>
                        <div><label class="hms-label">Morse Fall</label><input type="number" min="0" max="125" name="fall_risk_score" class="hms-input"></div>
                        <div><label class="hms-label">Braden Score</label><input type="number" min="6" max="23" name="pressure_ulcer_score" class="hms-input"></div>
                    </div>
                    <div><label class="hms-label">Care Plan</label><textarea name="nursing_care_plan" rows="2" class="hms-input"></textarea></div>
                    <div><label class="hms-label">Shift Handover Note</label><textarea name="shift_handover_notes" rows="2" class="hms-input"></textarea></div>
                    <div class="flex justify-end gap-2"><button type="button" @click="careModal = false" class="hms-btn-secondary">Cancel</button><button type="submit" class="hms-btn-primary">Save</button></div>
                </form>
            </div>
        </div>

        <div x-cloak x-show="dischargeModal" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm no-print">
            <div @click.away="dischargeModal = false" @keydown.escape.window="dischargeModal = false" class="w-full max-w-md hms-card p-6 space-y-4 shadow-2xl">
                <h3 class="text-base font-bold">Discharge {{ $patient->name ?? 'Patient' }}</h3>
                <form method="POST" action="{{ route('wards.discharge', $admission->id) }}" class="space-y-4">
                    @csrf
                    <div><label class="hms-label">Discharge Summary</label><textarea name="discharge_notes" rows="3" class="hms-input"></textarea></div>
                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-[#FFF8E1] dark:bg-amber-950/30 border border-[#FFE082] dark:border-amber-800/70 cursor-pointer text-xs"><input type="checkbox" name="send_to_cleaning" value="1" checked class="mt-0.5 rounded border-amber-400 text-amber-600"><span class="text-[#8D5300] dark:text-amber-200"><strong>Send Bed {{ $admission->bed->bed_number ?? '' }} to Housekeeping / Cleaning</strong></span></label>
                    <div class="flex justify-end gap-2"><button type="button" @click="dischargeModal = false" class="hms-btn-secondary">Cancel</button><button type="submit" class="hms-btn-danger">Complete Discharge</button></div>
                </form>
            </div>
        </div>

        @include('wards.transfer_modal')
    </div>
</x-app-layout>

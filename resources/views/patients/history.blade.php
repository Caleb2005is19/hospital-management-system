<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
            <div>
                <a href="{{ route('ehr.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6] hover:underline mb-1">
                    <x-icon name="arrow-left" class="w-3.5 h-3.5" />
                    Back to Records Archive
                </a>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="hms-page-title">{{ $patient->name }}</h1>
                    <span class="hms-badge-blue font-mono">{{ $patient->patient_number ?? 'PT-#' . $patient->id }}</span>
                    @if($patient->allergies)
                        <span class="hms-badge-danger">
                            <x-icon name="alert-triangle" class="w-3 h-3" />
                            Allergy: {{ $patient->allergies }}
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Gender: <strong class="text-slate-800 dark:text-slate-200">{{ ucfirst($patient->gender ?? 'N/A') }}</strong> &bull;
                    Age: <strong class="text-slate-800 dark:text-slate-200">{{ $patient->dob ? \Carbon\Carbon::parse($patient->dob)->age . ' yrs' : 'N/A' }}</strong> &bull;
                    Phone: <strong class="text-slate-800 dark:text-slate-200 font-mono">{{ $patient->phone ?? 'N/A' }}</strong>
                </p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-4">
        <h2 class="hms-section-title text-base">Encounter Timeline ({{ $patient->encounters->count() }} Visits)</h2>

        @forelse($patient->encounters as $encounter)
            @php
                $triage = $encounter->triage;
                $legacyVital = $patientVitals ? $patientVitals->where('created_at', '<=', $encounter->created_at)->first() : null;
            @endphp
            <article class="hms-card overflow-hidden">
                <div class="bg-slate-50/80 dark:bg-[#152036] px-6 py-3.5 border-b border-slate-200 dark:border-[#24324B] flex justify-between items-center flex-wrap gap-2">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="font-bold text-slate-900 dark:text-white text-sm">{{ $encounter->created_at->format('d M Y, H:i') }}</span>
                        <span class="font-mono text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6]">{{ $encounter->encounter_number }}</span>
                        <span class="hms-badge-neutral uppercase text-[10px]">{{ str_replace('_', ' ', $encounter->status) }}</span>
                    </div>
                    <span class="hms-badge-blue text-[10px]">{{ $encounter->type }}</span>
                </div>

                <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-6 text-sm">
                    <div class="space-y-1.5">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#008B9E] dark:text-[#26C6DA] mb-2">1. Vitals &amp; Triage</h3>
                        @if($triage)
                            <p class="tabular-nums">BP: <strong>{{ $triage->bp ?? 'N/A' }}</strong></p>
                            <p class="tabular-nums">Temp: <strong>{{ $triage->temp ? $triage->temp . ' °C' : 'N/A' }}</strong></p>
                            <p class="tabular-nums">Pulse: <strong>{{ $triage->pulse ? $triage->pulse . ' bpm' : 'N/A' }}</strong></p>
                            <p class="tabular-nums">SpO2: <strong>{{ $triage->spo2 ? $triage->spo2 . '%' : 'N/A' }}</strong></p>
                            @if($triage->chief_complaint)
                                <p class="text-xs text-slate-500 italic pt-1">"{{ $triage->chief_complaint }}"</p>
                            @endif
                        @elseif($legacyVital)
                            <p class="tabular-nums">BP: <strong>{{ $legacyVital->blood_pressure ?? 'N/A' }}</strong></p>
                            <p class="tabular-nums">Temp: <strong>{{ $legacyVital->temperature ?? 'N/A' }} °C</strong></p>
                            <p class="tabular-nums">Pulse: <strong>{{ $legacyVital->heart_rate ?? 'N/A' }} bpm</strong></p>
                        @else
                            <p class="text-xs text-slate-500 italic">No triage vitals recorded.</p>
                        @endif
                    </div>

                    <div class="space-y-1.5">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#1976D2] dark:text-[#64B5F6] mb-2">2. Consultation &amp; Diagnosis</h3>
                        @if($encounter->consultation)
                            <p><strong>HPI:</strong> {{ $encounter->consultation->history_presenting_illness ?? 'N/A' }}</p>
                            @if($encounter->consultation->physical_examination)
                                <p><strong>Exam:</strong> {{ $encounter->consultation->physical_examination }}</p>
                            @endif
                            <p class="text-[#D32F2F] dark:text-red-400 font-semibold"><strong>Diagnosis:</strong> {{ $encounter->consultation->diagnosis ?? 'N/A' }}</p>
                            @if($encounter->consultation->treatment_plan)
                                <p class="text-xs text-slate-600 dark:text-slate-400"><strong>Plan:</strong> {{ $encounter->consultation->treatment_plan }}</p>
                            @endif
                        @else
                            <p class="text-xs text-slate-500 italic">No consultation notes recorded.</p>
                        @endif
                    </div>

                    <div class="space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#009688] dark:text-teal-400 mb-2">3. Labs &amp; Medications</h3>
                        <div>
                            <span class="text-[11px] font-bold uppercase text-slate-500">Lab Orders</span>
                            @forelse($encounter->labOrders as $lab)
                                <div class="text-xs hms-subcard px-3 py-2 mt-1">
                                    <strong>{{ $lab->labTest->name ?? 'Laboratory Investigation' }}</strong> ({{ ucfirst(str_replace('_', ' ', $lab->status)) }})
                                    @if($lab->result)
                                        <span class="block font-mono text-[11px] text-[#2E7D32] dark:text-emerald-400 mt-0.5">Result: {{ $lab->result }}</span>
                                    @endif
                                </div>
                            @empty
                                <p class="text-xs text-slate-500 mt-0.5">None</p>
                            @endforelse
                        </div>

                        <div>
                            <span class="text-[11px] font-bold uppercase text-slate-500">Medications</span>
                            @forelse($encounter->prescriptions as $rx)
                                <div class="text-xs hms-subcard px-3 py-2 mt-1">
                                    <strong>{{ $rx->drug->item_name ?? 'Prescribed Drug' }}</strong> &mdash; {{ $rx->dosage ?? 'Standard' }} {{ $rx->frequency ? '(' . $rx->frequency . ')' : '' }} &bull; Qty: {{ $rx->quantity_prescribed ?? 1 }}
                                </div>
                            @empty
                                <p class="text-xs text-slate-500 mt-0.5">None</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="hms-card p-12 text-center text-sm text-slate-500 dark:text-slate-400">
                No encounters recorded yet for this patient.
            </div>
        @endforelse
    </div>
</x-app-layout>

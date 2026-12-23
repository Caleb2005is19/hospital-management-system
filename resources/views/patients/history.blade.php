<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-black tracking-tight text-slate-900 dark:text-white">
                        {{ $patient->name }}
                    </h1>
                    <span class="px-3 py-1 text-xs font-mono font-bold rounded-full bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                        {{ $patient->patient_number ?? 'PT-#' . $patient->id }}
                    </span>
                </div>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Gender: <strong class="text-slate-800 dark:text-slate-200">{{ ucfirst($patient->gender ?? 'N/A') }}</strong> &bull;
                    Age: <strong class="text-slate-800 dark:text-slate-200">{{ $patient->dob ? \Carbon\Carbon::parse($patient->dob)->age . ' yrs' : 'N/A' }}</strong> &bull;
                    Phone: <strong class="text-slate-800 dark:text-slate-200 font-mono">{{ $patient->phone ?? 'N/A' }}</strong>
                    @if($patient->allergies)
                        &bull; <span class="text-rose-600 dark:text-rose-400 font-bold">Allergies: {{ $patient->allergies }}</span>
                    @endif
                </p>
            </div>
            <a href="{{ route('ehr.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-bold transition">
                &larr; Back to Records Archive
            </a>
        </div>
    </x-slot>

    <div class="space-y-4">
        <h2 class="text-base font-bold text-slate-900 dark:text-white">
            Encounter Timeline ({{ $patient->encounters->count() }} Visits)
        </h2>

        @forelse($patient->encounters as $encounter)
            @php
                $triage = $encounter->triage;
                $legacyVital = $patientVitals ? $patientVitals->where('created_at', '<=', $encounter->created_at)->first() : null;
            @endphp
            <article class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden">
                <div class="bg-slate-50 dark:bg-slate-800/60 px-6 py-3.5 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center flex-wrap gap-2">
                    <div class="flex items-center gap-3">
                        <span class="font-bold text-slate-900 dark:text-white text-sm">{{ $encounter->created_at->format('d M Y, H:i') }}</span>
                        <span class="font-mono text-xs font-bold text-blue-600 dark:text-blue-400">{{ $encounter->encounter_number }}</span>
                        <span class="text-[11px] px-2.5 py-0.5 rounded-full font-bold uppercase bg-slate-200 dark:bg-slate-700 text-slate-800 dark:text-slate-200">
                            {{ str_replace('_', ' ', $encounter->status) }}
                        </span>
                    </div>
                    <span class="text-xs font-bold text-slate-500">{{ $encounter->type }}</span>
                </div>

                <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-6 text-sm">
                    <!-- 1. Triage / Vitals -->
                    <div class="space-y-1.5">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-sky-700 dark:text-sky-400 mb-2">1. Vitals &amp; Triage</h3>
                        @if($triage)
                            <p class="text-slate-700 dark:text-slate-300">BP: <strong>{{ $triage->bp ?? 'N/A' }}</strong></p>
                            <p class="text-slate-700 dark:text-slate-300">Temp: <strong>{{ $triage->temp ? $triage->temp . ' °C' : 'N/A' }}</strong></p>
                            <p class="text-slate-700 dark:text-slate-300">Pulse: <strong>{{ $triage->pulse ? $triage->pulse . ' bpm' : 'N/A' }}</strong></p>
                            <p class="text-slate-700 dark:text-slate-300">SpO2: <strong>{{ $triage->spo2 ? $triage->spo2 . '%' : 'N/A' }}</strong></p>
                            @if($triage->chief_complaint)
                                <p class="text-xs text-slate-500 italic pt-1">"{{ $triage->chief_complaint }}"</p>
                            @endif
                        @elseif($legacyVital)
                            <p class="text-slate-700 dark:text-slate-300">BP: <strong>{{ $legacyVital->blood_pressure ?? 'N/A' }}</strong></p>
                            <p class="text-slate-700 dark:text-slate-300">Temp: <strong>{{ $legacyVital->temperature ?? 'N/A' }} °C</strong></p>
                            <p class="text-slate-700 dark:text-slate-300">Pulse: <strong>{{ $legacyVital->heart_rate ?? 'N/A' }} bpm</strong></p>
                        @else
                            <p class="text-xs text-slate-500 italic">No triage vitals recorded for this visit.</p>
                        @endif
                    </div>

                    <!-- 2. Doctor Consultation -->
                    <div class="space-y-1.5">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-blue-700 dark:text-blue-400 mb-2">2. Clinical Notes &amp; Diagnosis</h3>
                        @if($encounter->consultation)
                            <p class="text-slate-700 dark:text-slate-300"><strong>HPI:</strong> {{ $encounter->consultation->history_presenting_illness ?? 'N/A' }}</p>
                            @if($encounter->consultation->physical_examination)
                                <p class="text-slate-700 dark:text-slate-300"><strong>Exam:</strong> {{ $encounter->consultation->physical_examination }}</p>
                            @endif
                            <p class="text-rose-700 dark:text-rose-400 font-semibold"><strong>Diagnosis:</strong> {{ $encounter->consultation->diagnosis ?? 'N/A' }}</p>
                            @if($encounter->consultation->treatment_plan)
                                <p class="text-xs text-slate-600 dark:text-slate-400"><strong>Plan:</strong> {{ $encounter->consultation->treatment_plan }}</p>
                            @endif
                        @else
                            <p class="text-xs text-slate-500 italic">No consultation notes recorded.</p>
                        @endif
                    </div>

                    <!-- 3. Labs & Medications -->
                    <div class="space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-teal-700 dark:text-teal-400 mb-2">3. Labs &amp; Medications</h3>
                        <div>
                            <span class="text-xs font-bold text-slate-500 uppercase">Lab Orders</span>
                            @forelse($encounter->labOrders as $lab)
                                <div class="text-xs bg-purple-50 dark:bg-purple-950/40 text-purple-900 dark:text-purple-200 border border-purple-200 dark:border-purple-800 px-2.5 py-1.5 rounded-lg mt-1">
                                    <strong>{{ $lab->labTest->name ?? 'Laboratory Investigation' }}</strong> ({{ ucfirst(str_replace('_', ' ', $lab->status)) }})
                                    @if($lab->result)
                                        <span class="block font-mono text-[11px] mt-0.5">Result: {{ $lab->result }}</span>
                                    @endif
                                </div>
                            @empty
                                <p class="text-xs text-slate-500 mt-0.5">None</p>
                            @endforelse
                        </div>

                        <div>
                            <span class="text-xs font-bold text-slate-500 uppercase">Medications</span>
                            @forelse($encounter->prescriptions as $rx)
                                <div class="text-xs bg-emerald-50 dark:bg-emerald-950/40 text-emerald-900 dark:text-emerald-200 border border-emerald-200 dark:border-emerald-800 px-2.5 py-1.5 rounded-lg mt-1">
                                    <strong>{{ $rx->drug->item_name ?? 'Prescribed Drug' }}</strong> — {{ $rx->dosage ?? 'Standard' }} {{ $rx->frequency ? '(' . $rx->frequency . ')' : '' }} &bull; Qty: {{ $rx->quantity_prescribed ?? 1 }}
                                </div>
                            @empty
                                <p class="text-xs text-slate-500 mt-0.5">None</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="bg-white dark:bg-slate-900 p-10 text-center rounded-2xl border border-slate-200 dark:border-slate-800 text-slate-500">
                No encounters recorded yet for this patient.
            </div>
        @endforelse
    </div>
</x-app-layout>

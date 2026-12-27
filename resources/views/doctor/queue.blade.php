<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="hms-page-title">Doctor Consultation Queue</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Triaged patients awaiting clinical review, diagnostic orders, and prescriptions
                </p>
            </div>
            <span class="hms-badge-blue self-start sm:self-auto tabular-nums">
                <x-icon name="stethoscope" class="w-3.5 h-3.5" />
                {{ $encounters->count() }} Active
            </span>
        </div>
    </x-slot>

    <div class="space-y-5">
        @if(session('message'))
            <div role="status" class="hms-alert-success">
                <x-icon name="check-circle" class="w-4 h-4 shrink-0" />
                <span>{{ session('message') }}</span>
            </div>
        @endif

        <section class="hms-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th scope="col" class="hms-th">Priority</th>
                            <th scope="col" class="hms-th">Encounter</th>
                            <th scope="col" class="hms-th">Patient</th>
                            <th scope="col" class="hms-th">Triage Vitals Summary</th>
                            <th scope="col" class="hms-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($encounters as $encounter)
                            @php
                                $prioBadge = match($encounter->triage?->priority) {
                                    'Emergency', 'Very Urgent' => 'hms-badge-danger',
                                    'Urgent' => 'hms-badge-warning',
                                    default => 'hms-badge-neutral',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70 transition">
                                <td class="hms-td">
                                    <span class="{{ $prioBadge }}">{{ $encounter->triage?->priority ?? 'Standard' }}</span>
                                </td>
                                <td class="hms-td font-mono text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6]">
                                    {{ $encounter->encounter_number }}
                                </td>
                                <td class="hms-td">
                                    <span class="font-semibold text-slate-900 dark:text-white block">{{ $encounter->patient->name ?? 'Patient' }}</span>
                                    <span class="text-xs text-slate-500 font-mono">{{ $encounter->patient->patient_number ?? '' }} &bull; {{ $encounter->patient->gender ?? '' }}</span>
                                </td>
                                <td class="hms-td text-xs">
                                    @if($encounter->triage)
                                        <div class="space-y-0.5 tabular-nums">
                                            <div><strong>BP:</strong> {{ $encounter->triage->bp ?? 'N/A' }} &bull; <strong>Temp:</strong> {{ $encounter->triage->temp ? $encounter->triage->temp . '°C' : 'N/A' }}</div>
                                            <div><strong>PR:</strong> {{ $encounter->triage->pulse ?? 'N/A' }} bpm &bull; <strong>SpO2:</strong> {{ $encounter->triage->spo2 ? $encounter->triage->spo2 . '%' : 'N/A' }}</div>
                                            <div class="text-slate-500 italic">"{{ Str::limit($encounter->triage->chief_complaint, 45) }}"</div>
                                        </div>
                                    @else
                                        <span class="text-slate-500 italic">No triage recorded</span>
                                    @endif
                                </td>
                                <td class="hms-td text-right">
                                    <a href="{{ route('doctor.consult', $encounter->id) }}" class="hms-btn-primary">
                                        Start Consult
                                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                    No patients currently queued for consultation.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>

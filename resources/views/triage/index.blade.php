<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="hms-page-title">Nurse Triage Queue</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Capture baseline vitals, assign urgency priority, and route patients to the doctor queue
                </p>
            </div>
            <span class="hms-badge-blue self-start sm:self-auto tabular-nums">
                <x-icon name="clock" class="w-3.5 h-3.5" />
                {{ $encounters->count() }} Waiting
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
                            <th scope="col" class="hms-th">Wait Time</th>
                            <th scope="col" class="hms-th">Encounter No.</th>
                            <th scope="col" class="hms-th">Patient</th>
                            <th scope="col" class="hms-th">Visit Type</th>
                            <th scope="col" class="hms-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($encounters as $encounter)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70 transition">
                                <td class="hms-td text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                    {{ $encounter->created_at->diffForHumans() }}
                                </td>
                                <td class="hms-td font-mono text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6]">
                                    {{ $encounter->encounter_number }}
                                </td>
                                <td class="hms-td">
                                    <span class="font-semibold text-slate-900 dark:text-white block">{{ $encounter->patient->name ?? 'Patient' }}</span>
                                    <span class="text-xs font-mono text-slate-500">{{ $encounter->patient->patient_number ?? '' }}</span>
                                </td>
                                <td class="hms-td">
                                    <span class="{{ $encounter->type === 'ER' ? 'hms-badge-danger' : 'hms-badge-blue' }}">
                                        {{ $encounter->type }}
                                    </span>
                                </td>
                                <td class="hms-td text-right">
                                    <a href="{{ route('triage.create', $encounter->id) }}" class="hms-btn-teal">
                                        <x-icon name="heart-pulse" class="w-3.5 h-3.5" />
                                        Take Vitals
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                    No patients currently waiting for triage.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>

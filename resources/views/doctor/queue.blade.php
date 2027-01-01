<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="hms-page-title">Doctor Consultation Queue</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Review triaged patients, track laboratory investigations and results, and route completed OPD visits to Pharmacy
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                <span class="hms-badge-blue tabular-nums">
                    <x-icon name="stethoscope" class="w-3.5 h-3.5" />
                    {{ $encounters->count() }} Ready
                </span>
                <span class="hms-badge-warning tabular-nums">
                    <x-icon name="flask-conical" class="w-3.5 h-3.5" />
                    {{ $awaitingInvestigations->count() }} Investigations
                </span>
            </div>
        </div>
    </x-slot>

    <div class="space-y-5" x-data="{ tab: @js($tab) }">
        @if(session('message'))
            <div role="status" class="hms-alert-success">
                <x-icon name="check-circle" class="w-4 h-4 shrink-0" />
                <span>{{ session('message') }}</span>
            </div>
        @endif

        @if(session('error') || $errors->any())
            <div role="alert" class="hms-alert-error">
                <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" />
                <span>{{ session('error') ?? $errors->first() }}</span>
            </div>
        @endif

        {{-- Queue Tabs --}}
        <div class="inline-flex flex-wrap gap-1.5 bg-slate-100 dark:bg-[#111B2E] p-1 rounded-xl border border-slate-200 dark:border-[#24324B]">
            <button type="button"
                    @click="tab = 'ready'"
                    :class="tab === 'ready' ? 'bg-white dark:bg-[#17233B] text-[#1565C0] dark:text-[#64B5F6] shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-bold transition">
                <x-icon name="stethoscope" class="w-3.5 h-3.5" />
                Ready for Consultation
                <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-blue-100 dark:bg-blue-950 text-[#1565C0] dark:text-blue-300 tabular-nums">
                    {{ $encounters->count() }}
                </span>
            </button>
            <button type="button"
                    @click="tab = 'investigations'"
                    :class="tab === 'investigations' ? 'bg-white dark:bg-[#17233B] text-[#00695C] dark:text-[#26C6DA] shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-bold transition">
                <x-icon name="flask-conical" class="w-3.5 h-3.5" />
                Awaiting Investigations
                <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-amber-100 dark:bg-amber-950 text-[#B26A00] dark:text-amber-300 tabular-nums">
                    {{ $awaitingInvestigations->count() }}
                </span>
            </button>
        </div>

        {{-- TAB 1: READY FOR CONSULTATION --}}
        <section x-show="tab === 'ready'" class="hms-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th scope="col" class="hms-th">Priority</th>
                            <th scope="col" class="hms-th">Encounter</th>
                            <th scope="col" class="hms-th">Patient</th>
                            <th scope="col" class="hms-th">Triage Vitals Summary</th>
                            <th scope="col" class="hms-th">Lab Status</th>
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
                                $activeLabOrders = $encounter->labOrders->where('status', '!=', 'cancelled');
                                $readyLabCount = $activeLabOrders->whereIn('status', ['released', 'completed', 'validated'])->count();
                                $hasCritical = $activeLabOrders->where('flag', 'critical')->isNotEmpty();
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70 transition">
                                <td class="hms-td">
                                    <span class="{{ $prioBadge }}">{{ $encounter->triage?->priority ?? 'Standard' }}</span>
                                </td>
                                <td class="hms-td font-mono text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6] whitespace-nowrap">
                                    {{ $encounter->encounter_number }}
                                    <span class="block text-[10px] text-slate-400">{{ $encounter->type }}</span>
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
                                <td class="hms-td whitespace-nowrap">
                                    @if($activeLabOrders->isEmpty())
                                        <span class="text-xs text-slate-400">—</span>
                                    @elseif($hasCritical)
                                        <span class="hms-badge-danger">Critical Lab Result</span>
                                    @elseif($readyLabCount === $activeLabOrders->count())
                                        <span class="hms-badge-success">Results Ready ({{ $readyLabCount }})</span>
                                    @else
                                        <span class="hms-badge-warning">{{ $readyLabCount }}/{{ $activeLabOrders->count() }} Done</span>
                                    @endif
                                </td>
                                <td class="hms-td text-right whitespace-nowrap">
                                    <a href="{{ route('doctor.consult', $encounter->id) }}" class="hms-btn-primary">
                                        {{ $activeLabOrders->isNotEmpty() ? 'Continue Consult' : 'Start Consult' }}
                                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                    No patients currently queued for consultation.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- TAB 2: AWAITING INVESTIGATIONS --}}
        <section x-show="tab === 'investigations'" x-cloak class="space-y-4">
            <div class="hms-alert-info text-xs">
                <x-icon name="flask-conical" class="w-4 h-4 shrink-0" />
                <span>Track where patients sent to the Laboratory are in processing, inspect completed/released results inline, and click <strong>Continue Consultation</strong> to finalize and route OPD visits to Pharmacy.</span>
            </div>

            @forelse($awaitingInvestigations as $invEnc)
                @php
                    $orders = $invEnc->labOrders->where('status', '!=', 'cancelled')->values();
                    $totalOrders = $orders->count();
                    $doneOrders = $orders->whereIn('status', ['released', 'completed', 'validated'])->count();
                    $inProgressOrders = $orders->whereIn('status', ['sample_collected', 'sample_received', 'processing', 'result_entered'])->count();
                    $rejectedOrders = $orders->where('status', 'rejected')->count();
                    $hasCritical = $orders->where('flag', 'critical')->isNotEmpty();

                    $overallLabel = match(true) {
                        $totalOrders === 0 => 'Waiting Lab Order',
                        $hasCritical => 'Critical Result — Review Now',
                        $doneOrders === $totalOrders => 'All Results Ready',
                        $rejectedOrders > 0 => 'Specimen Rejected (Recollect)',
                        $inProgressOrders > 0 => 'In Laboratory Processing',
                        default => 'Awaiting Sample Collection',
                    };
                    $overallBadge = match(true) {
                        $hasCritical || $rejectedOrders > 0 => 'hms-badge-danger',
                        $doneOrders === $totalOrders && $totalOrders > 0 => 'hms-badge-success',
                        $inProgressOrders > 0 => 'hms-badge-cyan',
                        default => 'hms-badge-warning',
                    };
                @endphp
                <article class="hms-card overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 dark:border-[#24324B] flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div class="space-y-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ $invEnc->patient->name ?? 'Patient' }}</h2>
                                <span class="font-mono text-xs text-[#1976D2] dark:text-[#64B5F6] font-semibold">{{ $invEnc->encounter_number }}</span>
                                <span class="{{ $overallBadge }}">{{ $overallLabel }}</span>
                                @if($invEnc->status === 'waiting_lab')
                                    <span class="hms-badge-neutral text-[10px]">Location: Laboratory</span>
                                @else
                                    <span class="hms-badge-blue text-[10px]">Location: Returned to Doctor</span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $invEnc->patient->patient_number ?? '' }}
                                @if($invEnc->triage?->chief_complaint)
                                    &bull; Complaint: <span class="italic">"{{ Str::limit($invEnc->triage->chief_complaint, 60) }}"</span>
                                @endif
                                @if($totalOrders > 0)
                                    &bull; Progress: <strong class="tabular-nums">{{ $doneOrders }}/{{ $totalOrders }} complete</strong>
                                @endif
                            </p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            @if($totalOrders > 0)
                                <a href="{{ route('lab.print', $invEnc->id) }}" target="_blank" rel="noopener" class="hms-btn-secondary py-1.5 px-3 text-xs">
                                    <x-icon name="printer" class="w-3.5 h-3.5" />
                                    Lab Slip
                                </a>
                            @endif
                            <a href="{{ route('doctor.consult', $invEnc->id) }}" class="hms-btn-teal py-1.5 px-4 text-xs">
                                Continue Consultation
                                <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                            </a>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr>
                                    <th class="hms-th">Order</th>
                                    <th class="hms-th">Investigation</th>
                                    <th class="hms-th">Priority</th>
                                    <th class="hms-th">Lab Stage</th>
                                    <th class="hms-th">Test Result</th>
                                    <th class="hms-th">Flag</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                                @forelse($orders as $order)
                                    @php
                                        $stageBadge = match($order->status) {
                                            'released', 'completed', 'validated' => 'hms-badge-success',
                                            'result_entered' => 'hms-badge-blue',
                                            'sample_collected', 'sample_received', 'processing' => 'hms-badge-cyan',
                                            'rejected' => 'hms-badge-danger',
                                            default => 'hms-badge-warning',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="hms-td font-mono text-xs text-slate-500 whitespace-nowrap">{{ $order->order_number ?? '#ORD-' . $order->id }}</td>
                                        <td class="hms-td">
                                            <span class="font-semibold text-slate-900 dark:text-white">{{ $order->labTest?->name ?? 'Diagnostic Test' }}</span>
                                            <span class="block text-[11px] text-slate-500">{{ $order->specimen_type ?? $order->labTest?->sample_type ?? '' }}</span>
                                        </td>
                                        <td class="hms-td">
                                            <span class="{{ $order->priority === 'stat' ? 'hms-badge-danger' : ($order->priority === 'urgent' ? 'hms-badge-warning' : 'hms-badge-neutral') }} text-[10px]">
                                                {{ strtoupper($order->priority ?? 'routine') }}
                                            </span>
                                        </td>
                                        <td class="hms-td whitespace-nowrap">
                                            <span class="{{ $stageBadge }}">{{ $order->statusLabel() }}</span>
                                        </td>
                                        <td class="hms-td text-xs">
                                            @if($order->result)
                                                <span class="font-mono font-bold text-slate-900 dark:text-white">{{ $order->result }} {{ $order->result_unit }}</span>
                                                @if($order->reference_range)
                                                    <span class="block text-[10px] text-slate-500">Ref: {{ $order->reference_range }}</span>
                                                @endif
                                            @elseif($order->status === 'rejected')
                                                <span class="text-[#D32F2F] dark:text-red-400 italic">{{ $order->rejection_reason ?? 'Rejected' }}</span>
                                            @else
                                                <span class="text-slate-400 italic">Pending result</span>
                                            @endif
                                        </td>
                                        <td class="hms-td whitespace-nowrap">
                                            @if($order->flag === 'critical')
                                                <span class="hms-badge-danger">CRITICAL</span>
                                            @elseif(in_array($order->flag, ['low', 'high', 'abnormal']))
                                                <span class="hms-badge-warning">{{ strtoupper($order->flag) }}</span>
                                            @elseif($order->result)
                                                <span class="hms-badge-success">Normal</span>
                                            @else
                                                <span class="text-xs text-slate-400">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-6 text-center text-xs text-slate-500">
                                            Encounter marked awaiting lab, but no test orders have been submitted yet. Click <strong>Continue Consultation</strong> to select lab tests.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </article>
            @empty
                <div class="hms-card py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                    No patients are currently awaiting laboratory investigations.
                </div>
            @endforelse
        </section>
    </div>
</x-app-layout>

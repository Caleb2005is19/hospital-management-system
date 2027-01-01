<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="hms-page-title">Laboratory Diagnostics Workbench</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Specimen tracking, structured results, validation/release governance, and atomic billing sync
                </p>
            </div>
            <div class="flex items-center gap-2 self-start sm:self-auto">
                @if($metrics['unbilled_orders'] > 0)
                    <span class="hms-badge-danger">
                        {{ $metrics['unbilled_orders'] }} Unbilled Order(s)
                    </span>
                @else
                    <span class="hms-badge-success">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#2E7D32] dark:bg-emerald-400" aria-hidden="true"></span>
                        Billing Reconciled
                    </span>
                @endif
                @if($metrics['critical_results'] > 0)
                    <span class="hms-badge-danger">
                        {{ $metrics['critical_results'] }} Critical
                    </span>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="space-y-6" x-data="{ tab: @js($tab), showNewTest: false }">
        @if(session('message'))
            <div role="status" class="hms-alert-success">
                <x-icon name="check-circle" class="w-4 h-4 shrink-0" />
                <span>{{ session('message') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div role="alert" class="hms-alert-danger">
                <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" />
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div role="alert" class="hms-alert-danger">
                <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        {{-- Role-appropriate KPI Dashboard --}}
        <div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-8 gap-3">
            <div class="hms-card p-3.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Awaiting Sample</span>
                <p class="text-xl font-bold text-[#B26A00] dark:text-amber-400 mt-1 tabular-nums">{{ $metrics['awaiting_collection'] }}</p>
            </div>
            <div class="hms-card p-3.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Awaiting Process</span>
                <p class="text-xl font-bold text-[#008B9E] dark:text-[#26C6DA] mt-1 tabular-nums">{{ $metrics['awaiting_processing'] }}</p>
            </div>
            <div class="hms-card p-3.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">In Progress</span>
                <p class="text-xl font-bold text-[#1976D2] dark:text-[#64B5F6] mt-1 tabular-nums">{{ $metrics['processing'] }}</p>
            </div>
            <div class="hms-card p-3.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">To Validate</span>
                <p class="text-xl font-bold text-purple-600 dark:text-purple-400 mt-1 tabular-nums">{{ $metrics['awaiting_validation'] }}</p>
            </div>
            <div class="hms-card p-3.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Completed</span>
                <p class="text-xl font-bold text-[#2E7D32] dark:text-emerald-400 mt-1 tabular-nums">{{ $metrics['completed'] }}</p>
            </div>
            <div class="hms-card p-3.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Rejected</span>
                <p class="text-xl font-bold text-[#D32F2F] dark:text-red-400 mt-1 tabular-nums">{{ $metrics['rejected'] }}</p>
            </div>
            <div class="hms-card p-3.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Unbilled</span>
                <p class="text-xl font-bold {{ $metrics['unbilled_orders'] > 0 ? 'text-[#D32F2F] dark:text-red-400' : 'text-[#2E7D32] dark:text-emerald-400' }} mt-1 tabular-nums">{{ $metrics['unbilled_orders'] }}</p>
            </div>
            <div class="hms-card p-3.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Outstanding KES</span>
                <p class="text-lg font-bold text-slate-900 dark:text-white mt-1 tabular-nums">{{ number_format($metrics['outstanding_lab_charges'], 0) }}</p>
            </div>
        </div>

        {{-- Filters & Tabs --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="inline-flex flex-wrap gap-1.5 bg-slate-100 dark:bg-[#111B2E] p-1 rounded-xl border border-slate-200 dark:border-[#24324B]">
                <button type="button" @click="tab = 'queue'" :class="tab === 'queue' ? 'bg-white dark:bg-[#17233B] text-[#1565C0] dark:text-[#64B5F6] shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition">
                    Active Queue ({{ $pendingOrders->count() }})
                </button>
                <button type="button" @click="tab = 'validation'" :class="tab === 'validation' ? 'bg-white dark:bg-[#17233B] text-purple-700 dark:text-purple-300 shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition">
                    Validation ({{ $validationOrders->count() }})
                </button>
                <button type="button" @click="tab = 'completed'" :class="tab === 'completed' ? 'bg-white dark:bg-[#17233B] text-[#2E7D32] dark:text-emerald-400 shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition">
                    Released ({{ $completedOrders->count() }})
                </button>
                <button type="button" @click="tab = 'exceptions'" :class="tab === 'exceptions' ? 'bg-white dark:bg-[#17233B] text-[#D32F2F] dark:text-red-400 shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition">
                    Rejected / Cancelled ({{ $exceptionOrders->count() }})
                </button>
                <button type="button" @click="tab = 'catalogue'" :class="tab === 'catalogue' ? 'bg-white dark:bg-[#17233B] text-[#008B9E] dark:text-[#26C6DA] shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition">
                    Test Catalogue ({{ $labTests->count() }})
                </button>
            </div>

            <form method="GET" action="{{ route('lab.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="tab" :value="tab">
                <input type="text" name="search" value="{{ $search }}" placeholder="Search order, test, patient..." class="hms-input py-1.5 px-3 text-xs w-52">
                <select name="priority" class="hms-input py-1.5 px-2.5 text-xs w-28" onchange="this.form.submit()">
                    <option value="all" @selected($priorityFilter === 'all')>All Priority</option>
                    <option value="stat" @selected($priorityFilter === 'stat')>STAT</option>
                    <option value="urgent" @selected($priorityFilter === 'urgent')>Urgent</option>
                    <option value="routine" @selected($priorityFilter === 'routine')>Routine</option>
                </select>
                <button type="submit" class="hms-btn-secondary py-1.5 px-3 text-xs">Filter</button>
            </form>
        </div>

        {{-- TAB 1: ACTIVE WORKFLOW QUEUE --}}
        <section x-show="tab === 'queue'" class="hms-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-[#24324B] flex items-center justify-between">
                <h2 class="hms-section-title text-base">Active Diagnostics Queue ({{ $pendingOrders->count() }})</h2>
                <span class="text-xs text-slate-500 dark:text-slate-400">Flow: Confirmed → Sample Collected → Received → Processing → Result Entry → Validation → Release</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th scope="col" class="hms-th">Order & Priority</th>
                            <th scope="col" class="hms-th">Patient / Context</th>
                            <th scope="col" class="hms-th">Test & Specimen</th>
                            <th scope="col" class="hms-th">Billing</th>
                            <th scope="col" class="hms-th">Status</th>
                            <th scope="col" class="hms-th text-right">Workflow Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($pendingOrders as $order)
                            @php
                                $pat = $order->resolvedPatient();
                                $priorityClass = match($order->priority) {
                                    'stat' => 'hms-badge-danger',
                                    'urgent' => 'hms-badge-warning',
                                    default => 'hms-badge-blue',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70 transition align-top" x-data="{ rejectOpen: false }">
                                <td class="hms-td whitespace-nowrap">
                                    <span class="font-mono text-xs font-bold text-[#1976D2] dark:text-[#64B5F6] block">{{ $order->order_number ?? '#ORD-' . str_pad($order->id, 4, '0', STR_PAD_LEFT) }}</span>
                                    <span class="{{ $priorityClass }} mt-1">{{ strtoupper($order->priority ?? 'routine') }}</span>
                                </td>
                                <td class="hms-td">
                                    <span class="font-semibold text-slate-900 dark:text-white block">{{ $pat?->name ?? 'Patient' }}</span>
                                    <span class="text-xs font-mono text-slate-500">
                                        {{ $order->encounter?->encounter_number ?? ($order->admission ? 'IPD ' . $order->admission->admission_number : 'Direct') }}
                                    </span>
                                    @if($order->clinical_indication)
                                        <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 max-w-xs truncate" title="{{ $order->clinical_indication }}">
                                            Ind: {{ $order->clinical_indication }}
                                        </span>
                                    @endif
                                </td>
                                <td class="hms-td">
                                    <span class="font-semibold text-slate-900 dark:text-white block">{{ $order->labTest?->name ?? 'Diagnostic Test' }}</span>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ $order->specimen_type ?? $order->labTest?->sample_type ?? 'Specimen N/A' }}
                                        @if($order->labTest?->reference_range)
                                            · Ref: {{ $order->labTest->reference_range }} {{ $order->labTest->unit }}
                                        @endif
                                    </span>
                                </td>
                                <td class="hms-td whitespace-nowrap">
                                    @if($order->charge)
                                        <span class="text-xs font-semibold tabular-nums {{ $order->billing_status === 'paid' ? 'text-[#2E7D32] dark:text-emerald-400' : ($order->billing_status === 'waived' ? 'text-slate-500' : 'text-[#1976D2] dark:text-[#64B5F6]') }} block">
                                            KES {{ number_format((float) $order->charge->total_price, 2) }}
                                        </span>
                                        <span class="text-[10px] font-mono text-slate-500 uppercase">{{ $order->billing_status }} · {{ $order->charge->charge_number }}</span>
                                    @else
                                        <span class="hms-badge-danger">Unbilled</span>
                                        <form action="{{ route('lab.billing.sync', $order->id) }}" method="POST" class="mt-1">
                                            @csrf
                                            <button type="submit" class="text-[11px] font-bold text-[#1976D2] hover:underline">Post Charge</button>
                                        </form>
                                    @endif
                                </td>
                                <td class="hms-td whitespace-nowrap">
                                    @if(in_array($order->status, ['requested', 'ordered', 'pending', 'confirmed']))
                                        <span class="hms-badge-warning">{{ $order->statusLabel() }}</span>
                                    @elseif(in_array($order->status, ['sample_collected', 'sample_received']))
                                        <span class="hms-badge-cyan">{{ $order->statusLabel() }}</span>
                                    @elseif($order->status === 'processing')
                                        <span class="hms-badge-blue">{{ $order->statusLabel() }}</span>
                                    @endif
                                </td>
                                <td class="hms-td text-right">
                                    <div class="flex flex-col items-end gap-1.5">
                                        @if(in_array($order->status, ['requested', 'ordered', 'pending', 'confirmed']))
                                            <form action="{{ route('lab.update', $order->id) }}" method="POST" class="inline-flex gap-1.5">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="status" value="sample_collected">
                                                <button type="submit" class="hms-btn-secondary py-1.5 px-3 text-xs">Collect Sample</button>
                                            </form>
                                        @elseif($order->status === 'sample_collected')
                                            <div class="inline-flex gap-1.5">
                                                <form action="{{ route('lab.update', $order->id) }}" method="POST">
                                                    @csrf @method('PUT')
                                                    <input type="hidden" name="status" value="sample_received">
                                                    <button type="submit" class="hms-btn-secondary py-1.5 px-2.5 text-xs">Receive</button>
                                                </form>
                                                <form action="{{ route('lab.update', $order->id) }}" method="POST">
                                                    @csrf @method('PUT')
                                                    <input type="hidden" name="status" value="processing">
                                                    <button type="submit" class="hms-btn-primary py-1.5 px-2.5 text-xs">Process</button>
                                                </form>
                                            </div>
                                        @elseif($order->status === 'sample_received')
                                            <form action="{{ route('lab.update', $order->id) }}" method="POST">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="status" value="processing">
                                                <button type="submit" class="hms-btn-primary py-1.5 px-3 text-xs">Start Processing</button>
                                            </form>
                                        @elseif($order->status === 'processing')
                                            <form action="{{ route('lab.update', $order->id) }}" method="POST" class="flex flex-wrap items-center justify-end gap-1.5">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="status" value="result_entered">
                                                <select name="result_type" class="hms-input py-1 px-2 text-xs w-20">
                                                    <option value="text">Text</option>
                                                    <option value="numeric">Num</option>
                                                </select>
                                                <input type="text" name="result" placeholder="Result value/finding..." required class="hms-input py-1 px-2.5 text-xs w-40">
                                                <select name="flag" class="hms-input py-1 px-2 text-xs w-24">
                                                    <option value="">Auto Flag</option>
                                                    <option value="normal">Normal</option>
                                                    <option value="abnormal">Abnormal</option>
                                                    <option value="critical">Critical</option>
                                                </select>
                                                <button type="submit" class="hms-btn-teal py-1 px-3 text-xs">Submit Result</button>
                                            </form>
                                        @endif

                                        @if(in_array($order->status, ['sample_collected', 'sample_received', 'processing']))
                                            <button type="button" @click="rejectOpen = !rejectOpen" class="text-[11px] font-semibold text-[#D32F2F] dark:text-red-400 hover:underline">
                                                Reject Specimen / Cancel
                                            </button>
                                            <form x-show="rejectOpen" x-cloak action="{{ route('lab.update', $order->id) }}" method="POST" class="flex items-center gap-1.5 mt-1">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="status" value="rejected">
                                                <input type="text" name="rejection_reason" placeholder="Reason (hemolyzed, unlabeled...)" required class="hms-input py-1 px-2 text-xs w-48">
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#D32F2F] text-white text-xs font-bold">Reject</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No active lab orders in the queue.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- TAB 2: VALIDATION & RELEASE --}}
        <section x-show="tab === 'validation'" x-cloak class="hms-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-[#24324B] flex items-center justify-between">
                <h2 class="hms-section-title text-base">Results Awaiting Validation & Release ({{ $validationOrders->count() }})</h2>
                @if(!$canValidate)
                    <span class="hms-badge-warning">Validation requires Lab Manager or Hospital Manager role</span>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th scope="col" class="hms-th">Order</th>
                            <th scope="col" class="hms-th">Patient</th>
                            <th scope="col" class="hms-th">Test</th>
                            <th scope="col" class="hms-th">Entered Result</th>
                            <th scope="col" class="hms-th">Flag</th>
                            <th scope="col" class="hms-th text-right">Validation</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($validationOrders as $order)
                            <tr>
                                <td class="hms-td font-mono text-xs font-bold">{{ $order->order_number }}</td>
                                <td class="hms-td font-semibold text-slate-900 dark:text-white">{{ $order->resolvedPatient()?->name ?? 'Patient' }}</td>
                                <td class="hms-td">{{ $order->labTest?->name ?? 'Test' }}</td>
                                <td class="hms-td font-mono text-xs font-bold text-slate-900 dark:text-white">
                                    {{ $order->result }} {{ $order->result_unit }}
                                    @if($order->reference_range)
                                        <span class="block text-[10px] text-slate-500 font-normal">Ref: {{ $order->reference_range }}</span>
                                    @endif
                                </td>
                                <td class="hms-td">
                                    @if($order->flag === 'critical')
                                        <span class="hms-badge-danger">CRITICAL</span>
                                    @elseif(in_array($order->flag, ['low', 'high', 'abnormal']))
                                        <span class="hms-badge-warning">{{ strtoupper($order->flag) }}</span>
                                    @else
                                        <span class="hms-badge-success">Normal</span>
                                    @endif
                                </td>
                                <td class="hms-td text-right whitespace-nowrap">
                                    @if($canValidate)
                                        <form action="{{ route('lab.update', $order->id) }}" method="POST" class="inline-flex gap-1.5">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="status" value="released">
                                            <button type="submit" class="hms-btn-teal py-1.5 px-3 text-xs">Validate & Release</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">Pending supervisor review</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-sm text-slate-500">No results awaiting validation.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- TAB 3: COMPLETED / RELEASED HISTORY --}}
        <section x-show="tab === 'completed'" x-cloak class="hms-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-[#24324B]">
                <h2 class="hms-section-title text-base">Validated & Released Diagnostic History</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th scope="col" class="hms-th">Order</th>
                            <th scope="col" class="hms-th">Patient</th>
                            <th scope="col" class="hms-th">Investigation</th>
                            <th scope="col" class="hms-th">Result & Flag</th>
                            <th scope="col" class="hms-th">Billing</th>
                            <th scope="col" class="hms-th text-right">Report</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($completedOrders as $order)
                            <tr>
                                <td class="hms-td font-mono text-xs text-slate-500">{{ $order->order_number ?? '#ORD-' . str_pad($order->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td class="hms-td font-semibold text-slate-900 dark:text-white">{{ $order->resolvedPatient()?->name ?? 'Patient' }}</td>
                                <td class="hms-td">{{ $order->labTest?->name ?? 'Diagnostic Test' }}</td>
                                <td class="hms-td">
                                    <span class="font-mono text-xs font-semibold text-slate-800 dark:text-slate-100">{{ $order->result ?? 'Completed' }} {{ $order->result_unit }}</span>
                                    @if($order->flag === 'critical')
                                        <span class="hms-badge-danger ml-1">CRITICAL</span>
                                    @elseif(in_array($order->flag, ['low', 'high', 'abnormal']))
                                        <span class="hms-badge-warning ml-1">{{ strtoupper($order->flag) }}</span>
                                    @endif
                                    @if($order->amendment_count > 0)
                                        <span class="block text-[10px] text-amber-600">Amended ×{{ $order->amendment_count }}</span>
                                    @endif
                                </td>
                                <td class="hms-td text-xs font-mono">
                                    @if($order->charge)
                                        <span class="text-[#2E7D32] dark:text-emerald-400 font-semibold">KES {{ number_format((float) $order->charge->total_price, 2) }}</span>
                                        <span class="block text-[10px] text-slate-400">{{ $order->billing_status }}</span>
                                    @else
                                        <span class="hms-badge-danger">Unbilled</span>
                                    @endif
                                </td>
                                <td class="hms-td text-right">
                                    @if($order->encounter_id)
                                        <a href="{{ route('lab.print', $order->encounter_id) }}" target="_blank" rel="noopener" class="hms-badge-success hover:underline">
                                            <x-icon name="printer" class="w-3 h-3" />
                                            Print Report
                                        </a>
                                    @else
                                        <span class="hms-badge-success">{{ $order->statusLabel() }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-sm text-slate-500">No recent completed test records.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- TAB 4: REJECTED / CANCELLED --}}
        <section x-show="tab === 'exceptions'" x-cloak class="hms-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-[#24324B]">
                <h2 class="hms-section-title text-base">Rejected Specimens & Cancelled Orders</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th scope="col" class="hms-th">Order</th>
                            <th scope="col" class="hms-th">Patient</th>
                            <th scope="col" class="hms-th">Test</th>
                            <th scope="col" class="hms-th">Reason</th>
                            <th scope="col" class="hms-th">Billing</th>
                            <th scope="col" class="hms-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($exceptionOrders as $order)
                            <tr>
                                <td class="hms-td font-mono text-xs font-bold">{{ $order->order_number }}</td>
                                <td class="hms-td">{{ $order->resolvedPatient()?->name ?? 'Patient' }}</td>
                                <td class="hms-td">{{ $order->labTest?->name ?? 'Test' }}</td>
                                <td class="hms-td text-xs text-slate-600 dark:text-slate-300">{{ $order->rejection_reason ?? $order->cancellation_reason ?? '—' }}</td>
                                <td class="hms-td text-xs uppercase font-mono">{{ $order->billing_status }}</td>
                                <td class="hms-td text-right">
                                    @if($order->status === 'rejected')
                                        <form action="{{ route('lab.update', $order->id) }}" method="POST">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="status" value="sample_collected">
                                            <button type="submit" class="hms-btn-secondary py-1 px-2.5 text-xs">Recollect Sample</button>
                                        </form>
                                    @else
                                        <span class="hms-badge-danger">Cancelled</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-sm text-slate-500">No rejected specimens or cancelled orders.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- TAB 5: LAB TEST CATALOGUE --}}
        <section x-show="tab === 'catalogue'" x-cloak class="space-y-4">
            <div class="hms-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-[#24324B] flex items-center justify-between">
                    <div>
                        <h2 class="hms-section-title text-base">Laboratory Test Catalogue & Panels</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Catalogue prices are snapshotted onto patient charges at order confirmation.</p>
                    </div>
                    @if($canManageCatalogue)
                        <button type="button" @click="showNewTest = !showNewTest" class="hms-btn-primary py-1.5 px-3 text-xs">
                            <x-icon name="plus" class="w-3.5 h-3.5" /> Add Test / Panel
                        </button>
                    @endif
                </div>

                @if($canManageCatalogue)
                    <form x-show="showNewTest" x-cloak action="{{ route('lab.tests.store') }}" method="POST" class="p-5 bg-slate-50 dark:bg-[#111B2E] border-b border-slate-200 dark:border-[#24324B] grid grid-cols-1 md:grid-cols-4 gap-3">
                        @csrf
                        <input type="text" name="code" placeholder="Code (e.g. LAB-LFT)" required class="hms-input text-xs">
                        <input type="text" name="name" placeholder="Test Name" required class="hms-input text-xs md:col-span-2">
                        <input type="number" step="0.01" min="0" name="price" placeholder="Price (KES)" required class="hms-input text-xs">
                        <input type="text" name="category" placeholder="Category (e.g. Hematology)" required class="hms-input text-xs">
                        <input type="text" name="sample_type" placeholder="Specimen (e.g. Whole Blood)" class="hms-input text-xs">
                        <input type="text" name="reference_range" placeholder="Ref Range (e.g. 12-16)" class="hms-input text-xs">
                        <input type="text" name="unit" placeholder="Unit (e.g. g/dL)" class="hms-input text-xs">
                        <input type="number" min="5" name="turnaround_minutes" value="60" placeholder="TAT (min)" class="hms-input text-xs">
                        <input type="text" name="sample_requirements" placeholder="Requirements (e.g. EDTA tube)" class="hms-input text-xs md:col-span-2">
                        <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                            <input type="checkbox" name="is_panel" value="1" class="rounded border-slate-300"> Panel Test
                        </label>
                        <input type="text" name="panel_items_text" placeholder="Panel components (comma-separated)" class="hms-input text-xs md:col-span-3">
                        <div class="flex justify-end">
                            <button type="submit" class="hms-btn-teal py-1.5 px-4 text-xs">Save Test</button>
                        </div>
                    </form>
                @endif

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr>
                                <th scope="col" class="hms-th">Code</th>
                                <th scope="col" class="hms-th">Investigation</th>
                                <th scope="col" class="hms-th">Specimen</th>
                                <th scope="col" class="hms-th">Ref Range</th>
                                <th scope="col" class="hms-th">TAT</th>
                                <th scope="col" class="hms-th text-right">Price (KES)</th>
                                <th scope="col" class="hms-th text-right">State</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                            @foreach($labTests as $test)
                                <tr>
                                    <td class="hms-td font-mono text-xs font-bold text-[#1976D2] dark:text-[#64B5F6]">{{ $test->code }}</td>
                                    <td class="hms-td">
                                        <span class="font-semibold text-slate-900 dark:text-white">{{ $test->name }}</span>
                                        @if($test->is_panel)
                                            <span class="hms-badge-cyan ml-1">PANEL</span>
                                        @endif
                                        <span class="block text-[11px] text-slate-500">{{ $test->category ?? 'General' }}</span>
                                    </td>
                                    <td class="hms-td text-xs">{{ $test->sample_type ?? '—' }}</td>
                                    <td class="hms-td text-xs font-mono">{{ $test->reference_range ? $test->reference_range . ' ' . $test->unit : '—' }}</td>
                                    <td class="hms-td text-xs tabular-nums">{{ $test->turnaround_minutes ?? 60 }}m</td>
                                    <td class="hms-td text-right font-semibold tabular-nums">{{ number_format((float) $test->price, 2) }}</td>
                                    <td class="hms-td text-right">
                                        @if($canManageCatalogue)
                                            <form action="{{ route('lab.tests.toggle', $test->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="{{ $test->is_active !== false ? 'hms-badge-success' : 'hms-badge-danger' }}">
                                                    {{ $test->is_active !== false ? 'Active' : 'Inactive' }}
                                                </button>
                                            </form>
                                        @else
                                            <span class="{{ $test->is_active !== false ? 'hms-badge-success' : 'hms-badge-danger' }}">
                                                {{ $test->is_active !== false ? 'Active' : 'Inactive' }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="hms-page-title">Laboratory Diagnostics Workbench</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Specimen accessioning, clinical analysis, verified results, and automatic billing sync
                </p>
            </div>
            <span class="hms-badge-success self-start sm:self-auto">
                <span class="w-1.5 h-1.5 rounded-full bg-[#2E7D32] dark:bg-emerald-400" aria-hidden="true"></span>
                Auto-Billing Active
            </span>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('message'))
            <div role="status" class="hms-alert-success">
                <x-icon name="check-circle" class="w-4 h-4 shrink-0" />
                <span>{{ session('message') }}</span>
            </div>
        @endif

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="hms-card p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Awaiting Sample</span>
                <p class="text-2xl font-bold text-[#B26A00] dark:text-amber-400 mt-1 tabular-nums">{{ $pendingOrders->whereIn('status', ['ordered', 'pending'])->count() }}</p>
            </div>
            <div class="hms-card p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Specimen Logged</span>
                <p class="text-2xl font-bold text-[#008B9E] dark:text-[#26C6DA] mt-1 tabular-nums">{{ $pendingOrders->where('status', 'sample_collected')->count() }}</p>
            </div>
            <div class="hms-card p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">In Processing</span>
                <p class="text-2xl font-bold text-[#1976D2] dark:text-[#64B5F6] mt-1 tabular-nums">{{ $pendingOrders->where('status', 'processing')->count() }}</p>
            </div>
            <div class="hms-card p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Completed</span>
                <p class="text-2xl font-bold text-[#2E7D32] dark:text-emerald-400 mt-1 tabular-nums">{{ $completedOrders->count() }}</p>
            </div>
        </div>

        <section class="hms-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-[#24324B] flex items-center justify-between">
                <h2 class="hms-section-title text-base">Pending Diagnostics ({{ $pendingOrders->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th scope="col" class="hms-th">Order ID</th>
                            <th scope="col" class="hms-th">Patient</th>
                            <th scope="col" class="hms-th">Test Details</th>
                            <th scope="col" class="hms-th">Status</th>
                            <th scope="col" class="hms-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($pendingOrders as $order)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70 transition">
                                <td class="hms-td font-mono text-xs font-bold text-[#1976D2] dark:text-[#64B5F6]">#ORD-{{ str_pad($order->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td class="hms-td">
                                    <span class="font-semibold text-slate-900 dark:text-white block">{{ $order->encounter->patient->name ?? 'Patient' }}</span>
                                    <span class="text-xs font-mono text-slate-500">{{ $order->encounter->encounter_number ?? 'ENC #' . $order->encounter_id }}</span>
                                </td>
                                <td class="hms-td">
                                    <span class="font-semibold text-slate-900 dark:text-white block">{{ $order->labTest->name ?? 'Diagnostic Test' }}</span>
                                    <span class="text-xs font-medium text-[#2E7D32] dark:text-emerald-400 tabular-nums">KES {{ number_format($order->labTest->price ?? 500, 2) }} (Auto-Billed)</span>
                                </td>
                                <td class="hms-td">
                                    @if(in_array($order->status, ['ordered', 'pending']))
                                        <span class="hms-badge-warning">Awaiting Sample</span>
                                    @elseif($order->status === 'sample_collected')
                                        <span class="hms-badge-cyan">Specimen Logged</span>
                                    @elseif($order->status === 'processing')
                                        <span class="hms-badge-blue">Analyzing</span>
                                    @endif
                                </td>
                                <td class="hms-td text-right whitespace-nowrap">
                                    <form action="{{ route('lab.update', $order->id) }}" method="POST" class="inline-flex items-center gap-2">
                                        @csrf
                                        @method('PUT')
                                        @if(in_array($order->status, ['ordered', 'pending']))
                                            <input type="hidden" name="status" value="sample_collected">
                                            <button type="submit" class="hms-btn-secondary py-1.5 px-3">Log Sample</button>
                                        @elseif($order->status === 'sample_collected')
                                            <input type="hidden" name="status" value="processing">
                                            <button type="submit" class="hms-btn-primary py-1.5 px-3">Run Test</button>
                                        @elseif($order->status === 'processing')
                                            <input type="hidden" name="status" value="completed">
                                            <input type="text" name="result" placeholder="Result findings..." required class="hms-input py-1.5 px-2.5 text-xs w-44">
                                            <button type="submit" class="hms-btn-teal py-1.5 px-3">Complete</button>
                                        @endif
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No pending lab orders in queue.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="hms-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-[#24324B]">
                <h2 class="hms-section-title text-base">Verified Diagnostic History</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th scope="col" class="hms-th">Order ID</th>
                            <th scope="col" class="hms-th">Patient</th>
                            <th scope="col" class="hms-th">Investigation</th>
                            <th scope="col" class="hms-th">Result</th>
                            <th scope="col" class="hms-th text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($completedOrders as $order)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70 transition">
                                <td class="hms-td font-mono text-xs text-slate-500">#ORD-{{ str_pad($order->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td class="hms-td font-semibold text-slate-900 dark:text-white">{{ $order->encounter->patient->name ?? 'Patient' }}</td>
                                <td class="hms-td">{{ $order->labTest->name ?? 'Diagnostic Test' }}</td>
                                <td class="hms-td font-mono text-xs font-semibold text-slate-800 dark:text-slate-100">{{ $order->result ?? 'Completed' }}</td>
                                <td class="hms-td text-right">
                                    <a href="{{ route('lab.print', $order->encounter_id) }}" target="_blank" rel="noopener" class="hms-badge-success hover:underline">
                                        <x-icon name="printer" class="w-3 h-3" />
                                        Dispatched
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-sm text-slate-500 dark:text-slate-400">No recent completed test records.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>

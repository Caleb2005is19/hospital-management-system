<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div>
                <h1 class="hms-page-title">Revenue Protection &amp; Anti-Fraud Control</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Clinical-to-billing reconciliation, two-man rule approvals, and charge reversal audit logs
                </p>
            </div>
            <span class="hms-badge-blue">
                <x-icon name="shield-check" class="w-3.5 h-3.5" />
                Integrity Monitor Active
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

        @if($errors->any())
            <div role="alert" class="hms-alert-error">
                <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <section>
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-3">Automated Service-to-Billing Cross Checks</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="hms-card p-5 space-y-3">
                    <div class="flex justify-between items-start gap-2">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Laboratory Diagnostics</span>
                            <p class="text-xl font-bold text-slate-900 dark:text-white mt-1 tabular-nums">
                                {{ $auditMetrics['lab']['completed'] }} / {{ $auditMetrics['lab']['billed'] }} Billed
                            </p>
                        </div>
                        <span class="{{ $auditMetrics['lab']['unmatched'] === 0 ? 'hms-badge-success' : 'hms-badge-danger' }} uppercase text-[10px]">
                            {{ str_replace('_', ' ', $auditMetrics['lab']['status']) }}
                        </span>
                    </div>
                    <div class="pt-3 border-t border-slate-100 dark:border-[#1C2A42] flex justify-between text-xs">
                        <span class="text-slate-500">Unmatched Tests</span>
                        <strong class="tabular-nums {{ $auditMetrics['lab']['unmatched'] > 0 ? 'text-[#D32F2F] dark:text-red-400' : 'text-[#2E7D32] dark:text-emerald-400' }}">
                            {{ $auditMetrics['lab']['unmatched'] }}
                        </strong>
                    </div>
                </div>

                <div class="hms-card p-5 space-y-3">
                    <div class="flex justify-between items-start gap-2">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Pharmacy Dispensary</span>
                            <p class="text-xl font-bold text-slate-900 dark:text-white mt-1 tabular-nums">
                                {{ $auditMetrics['pharmacy']['dispensed_units'] }} / {{ $auditMetrics['pharmacy']['billed_units'] }} Units
                            </p>
                        </div>
                        <span class="{{ $auditMetrics['pharmacy']['unmatched_units'] === 0 ? 'hms-badge-success' : 'hms-badge-danger' }} uppercase text-[10px]">
                            {{ str_replace('_', ' ', $auditMetrics['pharmacy']['status']) }}
                        </span>
                    </div>
                    <div class="pt-3 border-t border-slate-100 dark:border-[#1C2A42] flex justify-between text-xs">
                        <span class="text-slate-500">Unbilled Units</span>
                        <strong class="tabular-nums {{ $auditMetrics['pharmacy']['unmatched_units'] > 0 ? 'text-[#D32F2F] dark:text-red-400' : 'text-[#2E7D32] dark:text-emerald-400' }}">
                            {{ $auditMetrics['pharmacy']['unmatched_units'] }}
                        </strong>
                    </div>
                </div>

                <div class="hms-card p-5 space-y-3">
                    <div class="flex justify-between items-start gap-2">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Shift Cash Shortages</span>
                            <p class="text-xl font-bold text-[#D32F2F] dark:text-red-400 mt-1 tabular-nums">
                                KES {{ number_format($auditMetrics['cash_shortages'], 2) }}
                            </p>
                        </div>
                        <span class="w-9 h-9 rounded-xl bg-[#FFEBEE] dark:bg-red-950/50 text-[#D32F2F] dark:text-red-400 flex items-center justify-center">
                            <x-icon name="alert-triangle" class="w-4 h-4" />
                        </span>
                    </div>
                    <div class="pt-3 border-t border-slate-100 dark:border-[#1C2A42] flex justify-between text-xs">
                        <span class="text-slate-500">Pending Approvals</span>
                        <strong class="tabular-nums text-[#1976D2] dark:text-[#64B5F6]">{{ $auditMetrics['pending_adjustments'] }} Requests</strong>
                    </div>
                </div>
            </div>
        </section>

        @if(($auditMetrics['lab']['unbilled_orders'] ?? collect())->isNotEmpty())
            <section class="hms-card overflow-hidden border-[#D32F2F]/40">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-[#24324B] bg-[#FFEBEE]/50 dark:bg-red-950/20 flex items-center justify-between">
                    <div>
                        <h2 class="hms-section-title text-base text-[#D32F2F] dark:text-red-400">Unbilled Laboratory Orders Detected</h2>
                        <p class="text-xs text-slate-600 dark:text-slate-400">Legacy or interrupted lab orders missing a linked charge in the billing ledger</p>
                    </div>
                    <span class="hms-badge-danger">{{ $auditMetrics['lab']['unmatched'] }} Unlinked</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr>
                                <th class="hms-th">Order</th>
                                <th class="hms-th">Patient</th>
                                <th class="hms-th">Test</th>
                                <th class="hms-th text-right">Catalogue Price</th>
                                <th class="hms-th text-right">Reconcile</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                            @foreach($auditMetrics['lab']['unbilled_orders'] as $unbilled)
                                <tr>
                                    <td class="hms-td font-mono text-xs font-bold">{{ $unbilled->order_number ?? '#ORD-' . $unbilled->id }}</td>
                                    <td class="hms-td text-xs">{{ $unbilled->resolvedPatient()?->name ?? 'Patient' }}</td>
                                    <td class="hms-td text-xs font-semibold">{{ $unbilled->labTest?->name ?? 'Lab Test' }}</td>
                                    <td class="hms-td text-right text-xs font-mono tabular-nums">KES {{ number_format((float) ($unbilled->labTest?->price ?? 0), 2) }}</td>
                                    <td class="hms-td text-right">
                                        <form action="{{ route('lab.billing.sync', $unbilled->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="hms-btn-primary py-1 px-3 text-xs">Post Missing Charge</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section class="hms-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-[#24324B]">
                <h2 class="hms-section-title text-base">Two-Man Rule Adjustment Approvals</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Discounts and write-offs require separate managerial sign-off</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th scope="col" class="hms-th">Ref / Type</th>
                            <th scope="col" class="hms-th">Patient / Invoice</th>
                            <th scope="col" class="hms-th">Amount</th>
                            <th scope="col" class="hms-th">Requester &amp; Reason</th>
                            <th scope="col" class="hms-th">Status</th>
                            <th scope="col" class="hms-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($recentAdjustments as $adj)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70">
                                <td class="hms-td">
                                    <span class="font-mono font-semibold text-[#1976D2] dark:text-[#64B5F6] text-xs block">{{ $adj->adjustment_number }}</span>
                                    <span class="text-[11px] uppercase font-semibold text-slate-500">{{ $adj->type }}</span>
                                </td>
                                <td class="hms-td">
                                    <span class="font-semibold text-slate-900 dark:text-white block">{{ $adj->invoice->encounter->patient->name ?? 'Patient' }}</span>
                                    <span class="text-xs font-mono text-slate-500">{{ $adj->invoice->invoice_number }}</span>
                                </td>
                                <td class="hms-td font-mono font-semibold tabular-nums">KES {{ number_format($adj->amount, 2) }}</td>
                                <td class="hms-td text-xs">
                                    <span class="font-semibold block">{{ $adj->requester->name }}</span>
                                    <span class="text-slate-500 italic">"{{ $adj->reason }}"</span>
                                </td>
                                <td class="hms-td">
                                    <span class="{{ $adj->approval_status === 'approved' ? 'hms-badge-success' : ($adj->approval_status === 'pending' ? 'hms-badge-warning' : 'hms-badge-danger') }} uppercase text-[10px]">
                                        {{ $adj->approval_status }}
                                    </span>
                                </td>
                                <td class="hms-td text-right whitespace-nowrap">
                                    @if($adj->approval_status === 'pending')
                                        <div class="inline-flex gap-1.5">
                                            <form method="POST" action="{{ route('revenue.adjustment.action', $adj->id) }}">
                                                @csrf
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit" class="hms-btn-teal py-1 px-2.5">Approve</button>
                                            </form>
                                            <form method="POST" action="{{ route('revenue.adjustment.action', $adj->id) }}">
                                                @csrf
                                                <input type="hidden" name="action" value="reject">
                                                <input type="hidden" name="rejection_reason" value="Rejected by Finance Authority">
                                                <button type="submit" class="hms-btn-danger-soft py-1 px-2.5">Reject</button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-500">By {{ $adj->approver->name ?? 'System' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-sm text-slate-500">No adjustment requests on file.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="hms-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-[#24324B]">
                <h2 class="hms-section-title text-base">Immutable Charge Reversals Log</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Preserved records of reversed charges with mandatory reason notes</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th scope="col" class="hms-th">Charge Ref</th>
                            <th scope="col" class="hms-th">Patient</th>
                            <th scope="col" class="hms-th">Description</th>
                            <th scope="col" class="hms-th">Value</th>
                            <th scope="col" class="hms-th">Reason &amp; User</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($recentReversedCharges as $rev)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70">
                                <td class="hms-td font-mono text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6]">{{ $rev->charge_number }}</td>
                                <td class="hms-td font-semibold text-slate-900 dark:text-white">{{ $rev->patient->name }}</td>
                                <td class="hms-td">{{ $rev->description }}</td>
                                <td class="hms-td font-mono font-semibold text-[#D32F2F] dark:text-red-400 tabular-nums">KES {{ number_format($rev->total_price, 2) }}</td>
                                <td class="hms-td text-xs">
                                    <span class="font-semibold block">By {{ $rev->reverser->name ?? 'Staff' }}</span>
                                    <span class="text-slate-500 italic">"{{ $rev->reversal_reason }}"</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-sm text-slate-500">No charge reversals recorded.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>

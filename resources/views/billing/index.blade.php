<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div>
                <h1 class="hms-page-title">Billing &amp; Cashier Desk</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Session-gated checkout, multi-tender payments, and blind shift reconciliation
                </p>
            </div>
            @if($activeSession)
                <span class="hms-badge-success">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#2E7D32] dark:bg-emerald-400" aria-hidden="true"></span>
                    Shift {{ $activeSession->session_number }} Open
                </span>
            @else
                <span class="hms-badge-danger">
                    <x-icon name="lock" class="w-3 h-3" />
                    Shift Closed (Checkout Locked)
                </span>
            @endif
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

        <!-- Cashier Shift Bar -->
        <section class="hms-card p-5">
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                @if($activeSession)
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Current Active Shift</span>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white mt-0.5 tabular-nums">
                            {{ $activeSession->session_number }} &bull; Float: KES {{ number_format($activeSession->opening_float, 2) }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Opened {{ $activeSession->opened_at->format('d M Y, H:i') }} by {{ Auth::user()->name }}</p>
                    </div>

                    <form method="POST" action="{{ route('billing.session.end', $activeSession->id) }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full lg:w-auto">
                        @csrf
                        <input type="number" step="0.5" name="closing_cash_actual" placeholder="Physical Cash Counted" required aria-label="Physical cash counted" class="hms-input py-2 text-xs sm:w-44">
                        <input type="text" name="variance_reason" placeholder="Variance note (if any)" aria-label="Variance reason" class="hms-input py-2 text-xs sm:w-48">
                        <button type="submit" class="hms-btn-danger py-2">
                            <x-icon name="lock" class="w-3.5 h-3.5" />
                            Close Shift
                        </button>
                    </form>
                @else
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#D32F2F] dark:text-red-400 block">No Active Shift</span>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white mt-0.5">Open Cashier Drawer to Accept Payments</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Record your opening float to enable multi-tender checkout</p>
                    </div>

                    <form method="POST" action="{{ route('billing.session.start') }}" class="flex items-center gap-2 w-full sm:w-auto">
                        @csrf
                        <input type="number" step="0.5" name="opening_float" placeholder="Opening Float (e.g. 5000)" required min="0" aria-label="Opening float" class="hms-input py-2 text-xs sm:w-52">
                        <button type="submit" class="hms-btn-primary py-2">Open Shift</button>
                    </form>
                @endif
            </div>
        </section>

        <!-- Revenue Metrics -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="hms-card p-5 flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Collected</span>
                    <p class="text-2xl font-bold text-[#2E7D32] dark:text-emerald-400 mt-1 tabular-nums">KES {{ number_format($totalCollected, 2) }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-[#E8F5E9] dark:bg-emerald-950/50 text-[#2E7D32] dark:text-emerald-400 flex items-center justify-center">
                    <x-icon name="wallet" class="w-5 h-5" />
                </span>
            </div>

            <div class="hms-card p-5 flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pending Receivables</span>
                    <p class="text-2xl font-bold text-[#B26A00] dark:text-amber-400 mt-1 tabular-nums">KES {{ number_format($unpaidTotal, 2) }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-[#FFF8E1] dark:bg-amber-950/50 text-[#B26A00] dark:text-amber-400 flex items-center justify-center">
                    <x-icon name="clock" class="w-5 h-5" />
                </span>
            </div>

            <div class="hms-card p-5 flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Unsettled Invoices</span>
                    <p class="text-2xl font-bold text-[#D32F2F] dark:text-red-400 mt-1 tabular-nums">{{ $pendingCount }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-[#FFEBEE] dark:bg-red-950/50 text-[#D32F2F] dark:text-red-400 flex items-center justify-center">
                    <x-icon name="receipt" class="w-5 h-5" />
                </span>
            </div>
        </div>

        <!-- Invoices Worklist -->
        <section class="hms-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-[#24324B]">
                <h2 class="hms-section-title text-base">Patient Invoices Worklist</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Open any encounter to inspect itemized charges and issue sequential receipts</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th scope="col" class="hms-th">Invoice / Date</th>
                            <th scope="col" class="hms-th">Patient</th>
                            <th scope="col" class="hms-th">Total Bill</th>
                            <th scope="col" class="hms-th">Amount Paid</th>
                            <th scope="col" class="hms-th">Status</th>
                            <th scope="col" class="hms-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($invoices as $inv)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70 transition">
                                <td class="hms-td">
                                    <span class="font-mono font-semibold text-[#1976D2] dark:text-[#64B5F6] text-xs block">{{ $inv->invoice_number }}</span>
                                    <span class="text-xs text-slate-500">{{ $inv->created_at->format('d M Y, H:i') }}</span>
                                </td>
                                <td class="hms-td">
                                    <span class="font-semibold text-slate-900 dark:text-white block">{{ $inv->encounter->patient->name ?? 'Walk-in OTC Client' }}</span>
                                    <span class="text-xs font-mono text-slate-500">{{ $inv->encounter->encounter_number ?? 'OTC Sale' }}</span>
                                </td>
                                <td class="hms-td font-mono font-semibold tabular-nums">KES {{ number_format($inv->total_amount, 2) }}</td>
                                <td class="hms-td font-mono font-semibold text-[#2E7D32] dark:text-emerald-400 tabular-nums">KES {{ number_format($inv->amount_paid, 2) }}</td>
                                <td class="hms-td">
                                    <span class="{{ $inv->status === 'paid' ? 'hms-badge-success' : ($inv->status === 'partially_paid' ? 'hms-badge-warning' : 'hms-badge-danger') }} uppercase text-[10px]">
                                        {{ str_replace('_', ' ', $inv->status) }}
                                    </span>
                                </td>
                                <td class="hms-td text-right">
                                    @if($inv->encounter_id)
                                        <a href="{{ route('billing.show', $inv->encounter_id) }}" class="hms-btn-primary py-1.5 px-3">
                                            Open Checkout
                                        </a>
                                    @else
                                        <span class="text-xs text-slate-500">Settled OTC</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No invoices recorded.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>

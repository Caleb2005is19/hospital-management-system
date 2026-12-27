<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div>
                <a href="{{ route('billing.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6] hover:underline mb-1">
                    <x-icon name="arrow-left" class="w-3.5 h-3.5" />
                    Back to Cashier Desk
                </a>
                <h1 class="hms-page-title">Invoice Checkout &mdash; {{ $encounter->patient->name }}</h1>
                <p class="text-xs font-mono text-slate-500 dark:text-slate-400 mt-1">{{ $encounter->encounter_number }} &bull; {{ $invoice->invoice_number }}</p>
            </div>
            <span class="{{ $invoice->status === 'paid' ? 'hms-badge-success' : ($invoice->status === 'partially_paid' ? 'hms-badge-warning' : 'hms-badge-danger') }} uppercase">
                {{ str_replace('_', ' ', $invoice->status) }}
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

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <div class="lg:col-span-2 space-y-6">
                <section class="hms-card overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-[#24324B]">
                        <h2 class="hms-section-title text-base">Itemized Clinical Charges</h2>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr>
                                    <th scope="col" class="hms-th">Ref</th>
                                    <th scope="col" class="hms-th">Description</th>
                                    <th scope="col" class="hms-th text-center">Qty</th>
                                    <th scope="col" class="hms-th text-right">Unit Price</th>
                                    <th scope="col" class="hms-th text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                                @forelse($encounter->charges as $charge)
                                    <tr class="{{ $charge->status === 'reversed' ? 'line-through opacity-50' : '' }}">
                                        <td class="hms-td font-mono text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6]">{{ $charge->charge_number }}</td>
                                        <td class="hms-td font-medium text-slate-900 dark:text-white">{{ $charge->description }}</td>
                                        <td class="hms-td text-center tabular-nums">{{ $charge->quantity }}</td>
                                        <td class="hms-td text-right font-mono text-xs tabular-nums">KES {{ number_format($charge->unit_price, 2) }}</td>
                                        <td class="hms-td text-right font-mono font-semibold text-xs tabular-nums">KES {{ number_format($charge->total_price, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-10 text-center text-sm text-slate-500">No charges attached to this encounter.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="bg-slate-50/80 dark:bg-[#152036] border-t-2 border-slate-200 dark:border-[#24324B] text-xs font-mono">
                                <tr>
                                    <td colspan="4" class="py-2.5 px-4 text-right font-sans font-bold uppercase text-slate-600 dark:text-slate-300">Total Billed</td>
                                    <td class="py-2.5 px-4 text-right font-bold text-slate-900 dark:text-white tabular-nums">KES {{ number_format($invoice->total_amount, 2) }}</td>
                                </tr>
                                <tr>
                                    <td colspan="4" class="py-2 px-4 text-right font-sans font-bold uppercase text-[#2E7D32] dark:text-emerald-400">Total Paid</td>
                                    <td class="py-2 px-4 text-right font-bold text-[#2E7D32] dark:text-emerald-400 tabular-nums">KES {{ number_format($invoice->amount_paid, 2) }}</td>
                                </tr>
                                <tr>
                                    <td colspan="4" class="py-2.5 px-4 text-right font-sans font-bold uppercase text-[#D32F2F] dark:text-red-400">Balance Due</td>
                                    <td class="py-2.5 px-4 text-right font-bold text-sm text-[#D32F2F] dark:text-red-400 tabular-nums">KES {{ number_format(max(0, $invoice->total_amount - $invoice->amount_paid), 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>

                @if($invoice->payments->count() > 0)
                    <section class="hms-card p-5 space-y-3">
                        <h3 class="hms-section-title text-sm">Official Receipts Issued</h3>
                        <div class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                            @foreach($invoice->payments as $pmt)
                                <div class="py-3 flex flex-wrap justify-between items-center gap-3 text-sm">
                                    <div>
                                        <strong class="text-slate-900 dark:text-white tabular-nums">KES {{ number_format($pmt->amount, 2) }} via {{ $pmt->payment_method }}</strong>
                                        <p class="text-xs text-slate-500">Ref: {{ $pmt->reference_number }} &bull; Cashier: {{ $pmt->cashier->name ?? 'Staff' }}</p>
                                    </div>
                                    @if($pmt->receipt)
                                        <a href="{{ route('billing.receipt.print', $pmt->receipt->id) }}" target="_blank" rel="noopener" class="hms-btn-secondary py-1.5 px-3">
                                            <x-icon name="printer" class="w-3.5 h-3.5" />
                                            {{ $pmt->receipt->receipt_number }}
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>

            <aside class="hms-card p-6 space-y-4">
                <h2 class="hms-section-title text-base border-b border-slate-200 dark:border-[#24324B] pb-3">Settle Bill (Multi-Tender)</h2>

                @if(!$activeSession)
                    <div class="hms-alert-error flex-col text-center py-6 space-y-2">
                        <x-icon name="lock" class="w-6 h-6 mx-auto" />
                        <p class="font-bold">Cashier Drawer Closed</p>
                        <p class="text-xs opacity-90">Open your shift session on the Cashier Desk before recording payments.</p>
                        <a href="{{ route('billing.index') }}" class="hms-btn-danger mt-1">Open Shift Now</a>
                    </div>
                @elseif($invoice->status !== 'paid')
                    <form method="POST" action="{{ route('billing.payment', $invoice->id) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label for="pay-method" class="hms-label">Payment Method *</label>
                            <select id="pay-method" name="payment_method" required class="hms-select">
                                <option value="M-PESA">M-PESA (Till / Paybill)</option>
                                <option value="Cash">Cash</option>
                                <option value="Card">Credit / Debit Card</option>
                                <option value="Insurance">Insurance / Corporate</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                            </select>
                        </div>

                        <div>
                            <label for="pay-amount" class="hms-label">Amount (KES) *</label>
                            <input id="pay-amount" type="number" step="0.5" name="amount" value="{{ max(0, $invoice->total_amount - $invoice->amount_paid) }}" required class="hms-input font-bold text-base tabular-nums">
                        </div>

                        <div>
                            <label for="pay-ref" class="hms-label">M-PESA / Transaction Ref</label>
                            <input id="pay-ref" type="text" name="reference_number" placeholder="e.g. QKH82910XZ" class="hms-input font-mono uppercase">
                        </div>

                        <button type="submit" class="hms-btn-teal w-full py-3 text-sm">
                            <x-icon name="check-circle" class="w-4 h-4" />
                            Receive Payment &amp; Issue Receipt
                        </button>
                    </form>
                @else
                    <div class="hms-subcard p-5 text-center space-y-2 border-emerald-200 dark:border-emerald-800/60 bg-[#E8F5E9] dark:bg-emerald-950/30">
                        <x-icon name="check-circle" class="w-8 h-8 text-[#2E7D32] dark:text-emerald-400 mx-auto" />
                        <h3 class="font-bold text-[#1B5E20] dark:text-emerald-200 text-sm">Settled in Full</h3>
                        <p class="text-xs text-[#2E7D32] dark:text-emerald-300">Patient is financially cleared for discharge.</p>
                        @if($invoice->payments->last()?->receipt)
                            <a href="{{ route('billing.receipt.print', $invoice->payments->last()->receipt->id) }}" target="_blank" rel="noopener" class="hms-btn-teal mt-2">
                                <x-icon name="printer" class="w-3.5 h-3.5" />
                                Print Receipt
                            </a>
                        @endif
                    </div>
                @endif
            </aside>
        </div>
    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div>
                <h2 class="font-black text-2xl text-slate-900 tracking-tight flex items-center gap-2">
                    <span class="p-2 bg-emerald-100 text-emerald-700 rounded-xl text-lg">💊</span>
                    Pharmacy Dispensary, POS & Stock Audit
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Clinical order fulfillment, retail POS, live inventory & immutable Bin Card logs</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Audit Engine Active
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

        <!-- Flash Messages -->
        @if(session('message'))
            <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-r-xl shadow-sm text-xs font-semibold text-emerald-800">
                ✓ {{ session('message') }}
            </div>
        @endif

        @if(session('error') || $errors->any())
            <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-xl shadow-sm text-xs text-red-700 font-semibold">
                ⚠️ {{ session('error') ?? $errors->first() }}
            </div>
        @endif

        <!-- TOP METRICS SUMMARY -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Rx In Queue</span>
                    <h4 class="text-2xl font-black text-amber-600 mt-1">
                        {{ $prescriptions->where('status', 'pending')->count() }}
                    </h4>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-base">⏳</div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Dispensed</span>
                    <h4 class="text-2xl font-black text-emerald-600 mt-1">
                        {{ $prescriptions->where('status', 'dispensed')->count() }}
                    </h4>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-base">✅</div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Low Stock Alert</span>
                    <h4 class="text-2xl font-black text-rose-600 mt-1">
                        {{ $lowStockCount }}
                    </h4>
                </div>
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold text-base">⚠️</div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Formulary Items</span>
                    <h4 class="text-2xl font-black text-slate-900 mt-1">
                        {{ $inventory->count() }}
                    </h4>
                </div>
                <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-700 flex items-center justify-center font-bold text-base">📦</div>
            </div>
        </div>

        <div class="space-y-6">

            <!-- CLINICAL QUEUE & DISPENSING -->
            <div class="space-y-6">

                <!-- 1. Queued Patients from Doctor -->
                @if($queuedEncounters->count() > 0)
                    <div class="bg-amber-50/70 border border-amber-200 p-5 rounded-2xl shadow-sm space-y-3">
                        <div class="flex justify-between items-center">
                            <h3 class="font-bold text-xs uppercase tracking-wider text-amber-900 flex items-center gap-1.5">
                                <span>👥</span> Patients Waiting for Prescription Fulfillment ({{ $queuedEncounters->count() }})
                            </h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            @foreach($queuedEncounters as $qEnc)
                                <div class="bg-white p-3.5 rounded-xl border border-amber-200 text-xs space-y-2">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <strong class="text-slate-900 block font-bold">{{ $qEnc->patient->name }}</strong>
                                            <span class="text-[10px] text-blue-600 font-mono font-semibold">{{ $qEnc->encounter_number }}</span>
                                        </div>
                                        <span class="px-2 py-0.5 rounded text-[9px] font-extrabold bg-amber-100 text-amber-900 uppercase">
                                            AWAITING DISPENSE
                                        </span>
                                    </div>

                                    @if($qEnc->consultation?->diagnosis)
                                        <div class="text-[11px] text-slate-600 bg-slate-50 p-1.5 rounded">
                                            <strong>Dx:</strong> {{ $qEnc->consultation->diagnosis }}
                                        </div>
                                    @endif

                                    <form method="POST" action="{{ route('pharmacy.prescription.store', $qEnc->id) }}" class="pt-2 border-t border-slate-100 space-y-1.5">
                                        @csrf
                                        <select name="inventory_id" required class="w-full text-xs border-slate-300 rounded-lg p-1.5 bg-slate-50 font-semibold">
                                            <option value="">-- Choose Stock Medicine --</option>
                                            @foreach($inventory as $item)
                                                <option value="{{ $item->id }}">
                                                    {{ $item->item_name }} ({{ $item->stock_quantity }} left | KSh {{ number_format($item->unit_price, 0) }})
                                                </option>
                                            @endforeach
                                        </select>

                                        <div class="grid grid-cols-3 gap-1 text-xs">
                                            <input type="text" name="dosage" placeholder="Dose (500mg)" required class="text-xs border-slate-300 rounded p-1">
                                            <input type="text" name="frequency" placeholder="Freq (TDS)" required class="text-xs border-slate-300 rounded p-1">
                                            <input type="number" name="quantity_prescribed" placeholder="Qty" required min="1" class="text-xs border-slate-300 rounded p-1 font-bold">
                                        </div>
                                        <input type="hidden" name="duration" value="5 Days">

                                        <button type="submit" class="w-full bg-amber-600 hover:bg-amber-700 text-white font-bold py-1.5 rounded-lg text-xs transition">
                                            + Add & Route to Dispenser
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- 2. Active Prescriptions Table -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="p-5 border-b border-slate-100 flex justify-between items-center">
                        <div>
                            <h3 class="font-bold text-base text-slate-900">Active Prescriptions Worklist</h3>
                            <p class="text-xs text-slate-400">Dispense medicines, decrement live stock & write audit logs</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-sm">
                            <thead class="bg-slate-50 font-bold uppercase text-slate-500 text-[10px] tracking-wider">
                                <tr>
                                    <th class="py-3 px-4 text-left">Patient Details</th>
                                    <th class="py-3 px-4 text-left">Medication & Regimen</th>
                                    <th class="py-3 px-4 text-left">Stock Check</th>
                                    <th class="py-3 px-4 text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($prescriptions as $presc)
                                    <tr class="hover:bg-slate-50/60 transition-colors {{ $presc->status === 'dispensed' ? 'bg-slate-50/30' : '' }}">
                                        <td class="py-3.5 px-4 align-top">
                                            <div class="font-black text-slate-900 text-sm">{{ $presc->encounter->patient->name }}</div>
                                            <span class="text-xs text-blue-600 font-mono font-bold">{{ $presc->encounter->encounter_number }}</span>
                                            
                                            <div class="mt-1">
                                                <a href="{{ route('pharmacy.print', $presc->encounter_id) }}" target="_blank" 
                                                   class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 px-2 py-0.5 rounded border border-emerald-200 transition">
                                                    <span>🖨️</span> Print Label
                                                </a>
                                            </div>
                                        </td>

                                        <td class="py-3.5 px-4 align-top">
                                            <span class="font-bold text-slate-900 block text-sm">{{ $presc->drug->item_name }}</span>
                                            <div class="inline-block bg-slate-100 text-slate-700 px-2 py-0.5 rounded text-xs font-semibold mt-1">
                                                {{ $presc->dosage }} • {{ $presc->frequency }} • {{ $presc->duration }}
                                            </div>
                                            <span class="text-[11px] text-slate-400 block mt-0.5">
                                                Qty: <strong class="text-slate-800 font-mono">{{ $presc->quantity_prescribed }} units</strong>
                                            </span>
                                        </td>

                                        <td class="py-3.5 px-4 align-top text-xs font-mono">
                                            <span class="px-2 py-1 rounded text-[10px] font-bold
                                                {{ $presc->drug->stock_quantity >= $presc->quantity_prescribed ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                                {{ $presc->drug->stock_quantity }} in stock
                                            </span>
                                            <span class="text-[10px] text-slate-400 block mt-1 font-sans">
                                                KES {{ number_format($presc->drug->unit_price * $presc->quantity_prescribed, 2) }}
                                            </span>
                                        </td>

                                        <td class="py-3.5 px-4 align-top text-center">
                                            @if($presc->status !== 'dispensed')
                                                <form method="POST" action="{{ route('pharmacy.dispense', $presc->id) }}">
                                                    @csrf
                                                    <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-4 py-2 rounded-xl transition shadow-sm hover:shadow">
                                                        Dispense 💊
                                                    </button>
                                                </form>
                                            @else
                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 uppercase border border-emerald-200">
                                                    ✓ Dispensed
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-8 text-center text-slate-400">
                                            No prescriptions in queue.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 3. IMMUTABLE BIN CARD AUDIT LOG & INVENTORY OPERATIONS -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden" x-data="{ activeTab: 'audit' }">
    <div class="border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 p-2 sm:p-3">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5 p-1 bg-slate-200/70 dark:bg-slate-800 rounded-xl text-xs font-bold" role="tablist" aria-label="Inventory operations">
            <button type="button" role="tab" :aria-selected="(activeTab === 'audit').toString()" @click="activeTab = 'audit'" :class="activeTab === 'audit' ? 'bg-white dark:bg-slate-900 text-blue-600 shadow-sm' : 'text-slate-600 dark:text-slate-400'" class="py-2 px-2.5 rounded-lg transition text-center">Audit Trail</button>
            <button type="button" role="tab" :aria-selected="(activeTab === 'otc').toString()" @click="activeTab = 'otc'" :class="activeTab === 'otc' ? 'bg-white dark:bg-slate-900 text-emerald-600 shadow-sm' : 'text-slate-600 dark:text-slate-400'" class="py-2 px-2.5 rounded-lg transition text-center">Walk-in Sale</button>
            <button type="button" role="tab" :aria-selected="(activeTab === 'receive').toString()" @click="activeTab = 'receive'" :class="activeTab === 'receive' ? 'bg-white dark:bg-slate-900 text-indigo-600 shadow-sm' : 'text-slate-600 dark:text-slate-400'" class="py-2 px-2.5 rounded-lg transition text-center">Receive Stock</button>
            <button type="button" role="tab" :aria-selected="(activeTab === 'adjust').toString()" @click="activeTab = 'adjust'" :class="activeTab === 'adjust' ? 'bg-white dark:bg-slate-900 text-rose-600 shadow-sm' : 'text-slate-600 dark:text-slate-400'" class="py-2 px-2.5 rounded-lg transition text-center">Adjustments</button>
        </div>
    </div>
    <div class="p-4 sm:p-6">
                <!-- AUDIT -->
        <div x-show="activeTab === 'audit'" class="space-y-3">
            <div class="flex justify-between items-center">
                <div>
                    <h3 class="font-bold text-sm text-slate-900 dark:text-white">📜 Bin Card Audit Trail</h3>
                    <p class="text-[11px] text-slate-500">Traceable stock movement history, responsible staff & timestamps</p>
                </div>
                <span class="text-[10px] font-bold bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded text-slate-500">Last 30 Movements</span>
            </div>

            <!-- Mobile Feed Cards -->
            <div class="space-y-2.5 sm:hidden">
                @forelse($auditLogs as $log)
                <div class="p-3 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700 text-xs space-y-1.5">
                    <div class="flex justify-between items-start">
                        <div>
                            <span class="font-black text-slate-900 dark:text-white text-sm block">{{ $log->inventory->item_name ?? 'Medication' }}</span>
                            <span class="text-[11px] font-semibold text-blue-600 dark:text-blue-400">
                                👤 {{ $log->user->name ?? 'System / Unknown Staff' }}
                            </span>
                        </div>
                        <span class="font-mono font-bold text-xs {{ $log->quantity_change > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $log->quantity_change > 0 ? '+' : '' }}{{ $log->quantity_change }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-[11px] text-slate-500 pt-1 border-t border-slate-200/60 dark:border-slate-700/60">
                        <span>🕒 {{ $log->created_at->format('d M Y, h:i A') }}</span>
                        <span class="font-mono">Bal: {{ $log->balance_before }} → <strong class="text-slate-800 dark:text-slate-200">{{ $log->balance_after }}</strong></span>
                    </div>

                    @if($log->reason)
                    <p class="text-[10px] text-slate-500 dark:text-slate-400 italic bg-white dark:bg-slate-900/60 p-1.5 rounded-lg border border-slate-100 dark:border-slate-800">
                        "{{ $log->reason }}"
                    </p>
                    @endif
                </div>
                @empty
                <p class="text-slate-400 text-center py-4">No audit logs recorded yet.</p>
                @endforelse
            </div>

            <!-- Desktop Table -->
            <div class="hidden sm:block overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                <table class="w-full text-left text-xs divide-y divide-slate-100 dark:divide-slate-800">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 text-[10px] uppercase font-bold">
                        <tr>
                            <th class="p-2.5">When (Timestamp)</th>
                            <th class="p-2.5">Who (Staff)</th>
                            <th class="p-2.5">Item</th>
                            <th class="p-2.5">Type</th>
                            <th class="p-2.5 text-center">Change</th>
                            <th class="p-2.5">Balance</th>
                            <th class="p-2.5">Reason / Note</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($auditLogs as $log)
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40">
                            <td class="p-2.5 whitespace-nowrap text-slate-700 dark:text-slate-300 font-mono text-[11px]">
                                {{ $log->created_at->format('d M Y, h:i A') }}
                            </td>
                            <td class="p-2.5 font-bold text-blue-600 dark:text-blue-400 whitespace-nowrap">
                                👤 {{ $log->user->name ?? 'System Staff' }}
                            </td>
                            <td class="p-2.5 font-bold text-slate-900 dark:text-white">
                                {{ $log->inventory->item_name ?? 'Medication' }}
                            </td>
                            <td class="p-2.5">
                                <span class="px-2 py-0.5 rounded text-[9px] font-extrabold uppercase bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                    {{ str_replace('_', ' ', $log->transaction_type) }}
                                </span>
                            </td>
                            <td class="p-2.5 text-center font-mono font-bold {{ $log->quantity_change > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $log->quantity_change > 0 ? '+' : '' }}{{ $log->quantity_change }}
                            </td>
                            <td class="p-2.5 font-mono text-slate-600 dark:text-slate-300">
                                {{ $log->balance_before }} → <strong class="text-slate-900 dark:text-white">{{ $log->balance_after }}</strong>
                            </td>
                            <td class="p-2.5 text-slate-500 text-[11px] truncate max-w-[150px]" title="{{ $log->reason }}">
                                {{ $log->reason ?? '—' }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- OTC -->
        <div x-show="activeTab === 'otc'" x-cloak class="max-w-md mx-auto">
            <form method="POST" action="{{ route('pharmacy.otc') }}" class="space-y-3 text-xs">
                @csrf
                <div><label for="otc-customer" class="block font-bold mb-1 text-slate-700 dark:text-slate-300">Client Name *</label><input id="otc-customer" type="text" name="customer_name" required class="w-full border border-slate-300 rounded-xl p-2 text-xs bg-slate-50 dark:bg-slate-800 dark:border-slate-700 text-slate-900 dark:text-white"></div>
                <div><label for="otc-drug" class="block font-bold mb-1 text-slate-700 dark:text-slate-300">Select Medicine *</label><select id="otc-drug" name="inventory_id" required class="w-full border border-slate-300 rounded-xl p-2 text-xs bg-slate-50 dark:bg-slate-800 dark:border-slate-700 text-slate-900 dark:text-white">@foreach($inventory as $item) @if($item->stock_quantity > 0)<option value="{{ $item->id }}">{{ $item->item_name }} ({{ $item->stock_quantity }} left | KSh {{ number_format($item->unit_price, 2) }})</option>@endif @endforeach</select></div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label for="otc-qty" class="block font-bold mb-1 text-slate-700 dark:text-slate-300">Quantity *</label><input id="otc-qty" type="number" name="quantity" min="1" value="1" required class="w-full border border-slate-300 rounded-xl p-2 text-xs bg-slate-50 dark:bg-slate-800 dark:border-slate-700 text-slate-900 dark:text-white"></div>
                    <div><label for="otc-payment" class="block font-bold mb-1 text-slate-700 dark:text-slate-300">Payment Method *</label><select id="otc-payment" name="payment_method" class="w-full border border-slate-300 rounded-xl p-2 text-xs bg-slate-50 dark:bg-slate-800 dark:border-slate-700 text-slate-900 dark:text-white"><option value="Cash">Cash</option><option value="M-PESA">M-PESA</option><option value="Card">Card</option><option value="Bank Transfer">Bank Transfer</option></select></div>
                </div>
                <div><label for="otc-ref" class="block font-bold mb-1 text-slate-700 dark:text-slate-300">Reference Code (Optional)</label><input id="otc-ref" type="text" name="reference_number" placeholder="e.g. M-PESA code" class="w-full border border-slate-300 rounded-xl p-2 text-xs bg-slate-50 dark:bg-slate-800 dark:border-slate-700 text-slate-900 dark:text-white"></div>
                <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-500 text-white font-bold py-2.5 rounded-xl text-xs transition">Complete Walk-in Sale</button>
            </form>
        </div>

        <!-- RECEIVE -->
        <div x-show="activeTab === 'receive'" x-cloak class="max-w-md mx-auto">
            <form method="POST" action="{{ route('pharmacy.drug.store') }}" class="space-y-2.5 text-xs">
                @csrf
                <div><label for="rcv-name" class="block font-bold mb-1 text-slate-700 dark:text-slate-300">Drug Name *</label><input id="rcv-name" type="text" name="item_name" required placeholder="e.g. Amoxicillin 500mg" class="w-full border border-slate-300 rounded-xl p-2 text-xs bg-slate-50 dark:bg-slate-800 dark:border-slate-700 text-slate-900 dark:text-white"></div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label for="rcv-category" class="block font-bold mb-1 text-slate-700 dark:text-slate-300">Category *</label><input id="rcv-category" type="text" name="category" required value="Medication" placeholder="e.g. Antibiotic" class="w-full border border-slate-300 rounded-xl p-2 text-xs bg-slate-50 dark:bg-slate-800 dark:border-slate-700 text-slate-900 dark:text-white"></div>
                    <div><label for="rcv-form" class="block font-bold mb-1 text-slate-700 dark:text-slate-300">Dosage Form *</label><select id="rcv-form" name="dosage_form" required class="w-full border border-slate-300 rounded-xl p-2 text-xs bg-slate-50 dark:bg-slate-800 dark:border-slate-700 text-slate-900 dark:text-white"><option value="Tablet">Tablet</option><option value="Capsule">Capsule</option><option value="Syrup">Syrup</option><option value="Injection">Injection</option><option value="Infusion">Infusion</option><option value="Inhaler">Inhaler</option><option value="Cream">Cream</option><option value="Drops">Drops</option></select></div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label for="rcv-qty" class="block font-bold mb-1 text-slate-700 dark:text-slate-300">Quantity *</label><input id="rcv-qty" type="number" name="stock_quantity" required min="1" class="w-full border border-slate-300 rounded-xl p-2 text-xs bg-slate-50 dark:bg-slate-800 dark:border-slate-700 text-slate-900 dark:text-white"></div>
                    <div><label for="rcv-price" class="block font-bold mb-1 text-slate-700 dark:text-slate-300">Unit Price (KES) *</label><input id="rcv-price" type="number" step="0.5" min="0" name="unit_price" required class="w-full border border-slate-300 rounded-xl p-2 text-xs bg-slate-50 dark:bg-slate-800 dark:border-slate-700 text-slate-900 dark:text-white"></div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label for="rcv-batch" class="block font-bold mb-1 text-slate-700 dark:text-slate-300">Batch No</label><input id="rcv-batch" type="text" name="batch_number" class="w-full border border-slate-300 rounded-xl p-2 text-xs bg-slate-50 dark:bg-slate-800 dark:border-slate-700 text-slate-900 dark:text-white"></div>
                    <div><label for="rcv-expiry" class="block font-bold mb-1 text-slate-700 dark:text-slate-300">Expiry Date</label><input id="rcv-expiry" type="date" name="expiry_date" class="w-full border border-slate-300 rounded-xl p-2 text-xs bg-slate-50 dark:bg-slate-800 dark:border-slate-700 text-slate-900 dark:text-white"></div>
                </div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-2.5 rounded-xl text-xs mt-1 transition">+ Receive Stock</button>
            </form>
        </div>

        <!-- ADJUST -->
        <div x-show="activeTab === 'adjust'" x-cloak class="max-w-md mx-auto">
            <form method="POST" id="adjustForm" onsubmit="event.preventDefault(); submitAdjustment();" class="space-y-2.5 text-xs">
                @csrf
                <div>
                    <label for="adjustDrugSelect" class="block font-bold mb-1 text-slate-700 dark:text-slate-300">Medication *</label>
                    <select id="adjustDrugSelect" required onchange="updateAdjustAction()" class="w-full border border-slate-300 rounded-xl p-2 text-xs bg-slate-50 dark:bg-slate-800 dark:border-slate-700 text-slate-900 dark:text-white">
                        <option value="">-- Choose medication --</option>
                        @foreach($inventory as $item)
                            <option value="{{ $item->id }}" data-action="{{ route('pharmacy.adjust', $item->id) }}">{{ $item->item_name }} (Qty: {{ $item->stock_quantity }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="adj-type" class="block font-bold mb-1 text-slate-700 dark:text-slate-300">Adjustment Type *</label>
                        <select id="adj-type" name="adjustment_type" class="w-full border border-slate-300 rounded-xl p-2 text-xs bg-slate-50 dark:bg-slate-800 dark:border-slate-700 text-slate-900 dark:text-white">
                            <option value="DAMAGE_EXPIRED">Damage / Expired Write-off</option>
                            <option value="ADJUST_DEDUCT">Deduct (Count Discrepancy)</option>
                            <option value="ADJUST_ADD">Add (Found Stock / Correction)</option>
                        </select>
                    </div>
                    <div>
                        <label for="adj-qty" class="block font-bold mb-1 text-slate-700 dark:text-slate-300">Units *</label>
                        <input id="adj-qty" type="number" name="quantity" required min="1" class="w-full border border-slate-300 rounded-xl p-2 text-xs bg-slate-50 dark:bg-slate-800 dark:border-slate-700 text-slate-900 dark:text-white">
                    </div>
                </div>
                <div>
                    <label for="adj-reason" class="block font-bold mb-1 text-slate-700 dark:text-slate-300">Audit Reason Note * (min 5 chars)</label>
                    <textarea id="adj-reason" name="reason" required minlength="5" rows="2" placeholder="Document why stock is being adjusted..." class="w-full border border-slate-300 rounded-xl p-2 text-xs bg-slate-50 dark:bg-slate-800 dark:border-slate-700 text-slate-900 dark:text-white"></textarea>
                </div>
                <button type="submit" class="w-full bg-rose-600 hover:bg-rose-500 text-white font-bold py-2.5 rounded-xl text-xs mt-1 transition">Record Stock Adjustment</button>
            </form>
        </div>
    </div>
</div>
</div>
</div>
</div>
<script>
function updateAdjustAction(){
    const s = document.getElementById('adjustDrugSelect');
    const o = s.options[s.selectedIndex];
    const f = document.getElementById('adjustForm');
    if (o && o.dataset.action) { f.action = o.dataset.action; }
}
function submitAdjustment(){
    const f = document.getElementById('adjustForm');
    if (!f.action || f.action === window.location.href || f.action.includes('undefined')) {
        alert('Please select a medication first.');
        return;
    }
    f.submit();
}
</script>
</x-app-layout>

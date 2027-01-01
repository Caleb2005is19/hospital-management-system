<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lab Report - {{ $encounter->encounter_number ?? 'ENC #' . $encounter->id }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; background: white; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 py-8 px-4 font-sans">
    <div class="max-w-3xl mx-auto bg-white p-8 rounded-xl shadow border border-slate-200">
        <div class="no-print flex justify-between items-center mb-6 pb-4 border-b border-slate-200">
            <button onclick="window.history.back()" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-bold rounded-lg transition">
                &larr; Back
            </button>
            <button onclick="window.print()" class="px-5 py-2 bg-[#1976D2] hover:bg-[#1565C0] text-white text-xs font-bold rounded-lg shadow transition">
                Print Report
            </button>
        </div>

        <div class="border-b-2 border-slate-800 pb-4 mb-6">
            <div class="flex justify-between items-start">
                <div>
                    <h1 class="text-2xl font-black tracking-tight text-slate-900 uppercase">
                        {{ $encounter->hospital?->name ?? 'HOSPITAL DIAGNOSTICS LAB' }}
                    </h1>
                    <p class="text-xs text-slate-500 font-medium">Department of Clinical Pathology & Laboratory Medicine</p>
                </div>
                <div class="text-right">
                    <span class="inline-block px-3 py-1 bg-emerald-100 text-emerald-800 font-bold text-xs rounded-full uppercase">Official Lab Report</span>
                    <p class="text-xs text-slate-400 mt-1">Printed: {{ now()->format('d M Y H:i') }}</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 bg-slate-50 p-4 rounded-lg text-xs mb-6 border border-slate-200">
            <div>
                <p><span class="font-bold text-slate-500 uppercase">Patient:</span> <strong class="text-slate-900">{{ $encounter->patient->name ?? 'Patient' }}</strong></p>
                <p class="mt-1"><span class="font-bold text-slate-500 uppercase">Patient No:</span> {{ $encounter->patient->patient_number ?? '#PT-' . $encounter->patient_id }}</p>
                <p class="mt-1"><span class="font-bold text-slate-500 uppercase">Gender:</span> {{ $encounter->patient->gender ?? 'N/A' }}</p>
            </div>
            <div>
                <p><span class="font-bold text-slate-500 uppercase">Encounter:</span> {{ $encounter->encounter_number ?? '#ENC-' . $encounter->id }}</p>
                <p class="mt-1"><span class="font-bold text-slate-500 uppercase">Ordering Clinician:</span> {{ $labOrders->first()?->doctor?->name ?? 'Attending Clinician' }}</p>
                <p class="mt-1"><span class="font-bold text-slate-500 uppercase">Order Date:</span> {{ $encounter->created_at?->format('d M Y H:i') }}</p>
            </div>
        </div>

        <div class="mb-8">
            <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-3">Diagnostic Panel Results</h2>
            <table class="w-full border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b-2 border-slate-300 text-slate-600">
                        <th class="py-2.5 px-2">Investigation</th>
                        <th class="py-2.5 px-2">Specimen</th>
                        <th class="py-2.5 px-2">Result</th>
                        <th class="py-2.5 px-2">Ref Range</th>
                        <th class="py-2.5 px-2">Flag</th>
                        <th class="py-2.5 px-2">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($labOrders as $order)
                        <tr>
                            <td class="py-3 px-2">
                                <div class="font-bold text-slate-800">{{ $order->labTest?->name ?? 'Diagnostic Test' }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">{{ $order->order_number ?? '#ORD-' . $order->id }}</div>
                            </td>
                            <td class="py-3 px-2 text-slate-600">{{ $order->specimen_type ?? $order->labTest?->sample_type ?? '—' }}</td>
                            <td class="py-3 px-2 font-mono font-bold text-slate-900">
                                {{ $order->result ?? 'Pending' }} {{ $order->result_unit }}
                            </td>
                            <td class="py-3 px-2 font-mono text-slate-500">{{ $order->reference_range ?? $order->labTest?->reference_range ?? '—' }}</td>
                            <td class="py-3 px-2">
                                @if($order->flag === 'critical')
                                    <span class="px-1.5 py-0.5 rounded bg-red-100 text-red-800 font-bold text-[10px] uppercase">Critical</span>
                                @elseif(in_array($order->flag, ['low', 'high', 'abnormal']))
                                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px] uppercase">{{ $order->flag }}</span>
                                @else
                                    <span class="text-slate-500">{{ $order->flag ? ucfirst($order->flag) : '—' }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-2">
                                <span class="uppercase text-[10px] font-bold px-2 py-0.5 rounded {{ in_array($order->status, ['released', 'completed', 'validated']) ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $order->statusLabel() }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-4 text-center text-slate-400">No laboratory tests recorded for this encounter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-200 pt-6 mt-10 grid grid-cols-2 gap-8 text-xs">
            <div>
                <p class="font-bold text-slate-600 uppercase">Validated / Released By</p>
                <p class="mt-2 font-semibold text-slate-800">{{ $labOrders->first(fn ($o) => $o->validator)?->validator?->name ?? 'Authorized Lab Manager' }}</p>
                <p class="text-[10px] text-slate-400 mt-1">Electronic Laboratory Verification</p>
            </div>
            <div>
                <p class="font-bold text-slate-600 uppercase">Billing Reference</p>
                <p class="mt-2 font-mono text-slate-700">{{ $labOrders->pluck('charge.charge_number')->filter()->implode(', ') ?: 'See Encounter Invoice' }}</p>
                <p class="text-[10px] text-slate-400 mt-1">Integrated HMS Billing Ledger</p>
            </div>
        </div>
    </div>
</body>
</html>

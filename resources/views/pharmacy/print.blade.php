<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dispensing Label — {{ $encounter->encounter_number }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-slate-100 text-slate-900 p-6 font-sans antialiased">

    <div class="max-w-lg mx-auto mb-4 flex items-center justify-between no-print">
        <a href="{{ route('pharmacy.index') }}" class="text-xs font-bold text-slate-700 hover:text-slate-900 transition">
            &larr; Back to Pharmacy
        </a>
        <button type="button" onclick="window.print()" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-4 py-2 rounded-xl text-xs shadow-sm transition">
            Print Dispensing Label
        </button>
    </div>

    <main class="max-w-lg mx-auto bg-white p-6 rounded-2xl shadow-sm border border-slate-200 space-y-5">
        <header class="text-center border-b-2 border-slate-900 pb-4">
            <h1 class="text-lg font-black tracking-tight uppercase">LifeCare Hospital Pharmacy</h1>
            <p class="text-xs text-slate-500 mt-0.5">Official Medication Dispensing Label</p>
            <p class="text-xs font-mono font-bold text-emerald-700 mt-1">{{ $encounter->encounter_number }}</p>
        </header>

        <section class="grid grid-cols-2 gap-3 text-xs bg-slate-50 p-3.5 rounded-xl border border-slate-200">
            <div>
                <span class="block text-[10px] font-bold uppercase text-slate-500">Patient</span>
                <strong class="text-slate-900">{{ $encounter->patient->name ?? 'Patient' }}</strong>
            </div>
            <div>
                <span class="block text-[10px] font-bold uppercase text-slate-500">Patient No.</span>
                <strong class="font-mono text-slate-900">{{ $encounter->patient->patient_number ?? 'N/A' }}</strong>
            </div>
            <div>
                <span class="block text-[10px] font-bold uppercase text-slate-500">Date Issued</span>
                <span class="text-slate-800">{{ now()->format('d M Y, H:i') }}</span>
            </div>
            <div>
                <span class="block text-[10px] font-bold uppercase text-slate-500">Allergies</span>
                <strong class="{{ $encounter->patient?->allergies ? 'text-rose-600' : 'text-slate-700' }}">
                    {{ $encounter->patient->allergies ?? 'None recorded' }}
                </strong>
            </div>
        </section>

        <section class="space-y-2.5">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Prescribed Medications</h2>
            @forelse($encounter->prescriptions as $rx)
                <div class="p-3.5 rounded-xl border border-slate-200 space-y-1">
                    <div class="flex items-start justify-between gap-2">
                        <strong class="text-sm text-slate-900">{{ $rx->drug->item_name ?? 'Medication' }}</strong>
                        <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full {{ $rx->status === 'dispensed' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ $rx->status }}
                        </span>
                    </div>
                    <p class="text-xs font-semibold text-slate-700">
                        Dosage: {{ $rx->dosage }} &bull; {{ $rx->frequency }} &bull; {{ $rx->duration }}
                    </p>
                    <p class="text-xs text-slate-500">
                        Quantity: <strong class="text-slate-900 font-mono">{{ $rx->quantity_prescribed }}</strong>
                        @if($rx->pharmacist)
                            &bull; Dispensed by: {{ $rx->pharmacist->name }}
                        @endif
                    </p>
                </div>
            @empty
                <p class="text-xs text-slate-500 italic text-center py-4">No prescriptions attached to this encounter.</p>
            @endforelse
        </section>

        <footer class="border-t border-slate-200 pt-4 text-[11px] text-slate-500 space-y-1 text-center">
            <p class="font-semibold text-slate-700">Keep all medicines out of reach of children.</p>
            <p>Complete the full prescribed course unless advised otherwise by your clinician.</p>
        </footer>
    </main>

</body>
</html>

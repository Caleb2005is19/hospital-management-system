<x-app-layout>
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <a href="{{ route('wards.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-300">← Back to Ward Grid</a>
                <h1 class="text-xl font-black text-slate-900 dark:text-white mt-1">🔄 Automated Shift Handover</h1>
            </div>
            <form method="POST" action="{{ route('wards.handover.takeover') }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-500 text-white shadow">
                    ✓ Take Over Shift as {{ auth()->user()->name }}
                </button>
            </form>
        </div>
        @if(session('success'))
            <div class="p-3 rounded-xl bg-emerald-950/60 border border-emerald-800 text-emerald-300 text-xs">{{ session('success') }}</div>
        @endif
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($admissions as $adm)
                @php 
                    $v = $adm->vitals->first();
                    $fever = $v && $v->temperature >= 38.0;
                    $hypoxia = $v && $v->spo2 && $v->spo2 < 94;
                @endphp
                <div class="bg-white dark:bg-slate-900 border {{ ($fever || $hypoxia) ? 'border-rose-500' : 'border-slate-200 dark:border-slate-800' }} rounded-2xl p-4 space-y-3">
                    <div class="flex justify-between items-start">
                        <div>
                            <h2 class="text-sm font-black text-white">{{ $adm->patient->name }}</h2>
                            <span class="text-xs text-blue-400 font-bold">{{ $adm->bed->ward->name }} - Bed {{ $adm->bed->bed_number }}</span>
                        </div>
                        <span class="text-[10px] text-indigo-400 font-bold">Nurse: {{ $adm->nurseInCharge->name ?? 'Unassigned' }}</span>
                    </div>
                    <div class="grid grid-cols-4 gap-2 bg-slate-800/40 p-2.5 rounded-xl text-center text-xs">
                        <div><span class="text-[10px] text-slate-400 block">Temp</span><b class="{{ $fever ? 'text-rose-500 font-black' : 'text-white' }}">{{ $v->temperature ?? '-' }}°C</b></div>
                        <div><span class="text-[10px] text-slate-400 block">BP</span><b class="text-white">{{ $v->systolic_bp ? $v->systolic_bp . '/' . $v->diastolic_bp : '-' }}</b></div>
                        <div><span class="text-[10px] text-slate-400 block">Pulse</span><b class="text-white">{{ $v->pulse_rate ?? '-' }}</b></div>
                        <div><span class="text-[10px] text-slate-400 block">SpO2</span><b class="{{ $hypoxia ? 'text-amber-500 font-black' : 'text-blue-400' }}">{{ $v->spo2 ? $v->spo2 . '%' : '-' }}</b></div>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase">Active Medications</span>
                        <div class="mt-1 flex flex-wrap gap-1">
                            @forelse($adm->medications as $m)
                                <span class="px-2 py-0.5 rounded text-[10px] bg-emerald-950/60 border border-emerald-800 text-emerald-300">{{ $m->drug_name }} ({{ $m->dosage }} {{ $m->route }})</span>
                            @empty
                                <span class="text-[11px] text-slate-500 italic">No scheduled meds</span>
                            @endforelse
                        </div>
                    </div>
                    <div class="pt-2 text-right">
                        <a href="{{ route('wards.chart', $adm->id) }}" class="text-xs font-bold text-blue-400 hover:underline">Open Chart &rarr;</a>
                    </div>
                </div>
            @empty
                <div class="col-span-2 p-8 text-center bg-slate-900 border border-slate-800 rounded-2xl text-slate-400 text-xs">All beds vacant.</div>
            @endforelse
        </div>
    </div>
</x-app-layout>

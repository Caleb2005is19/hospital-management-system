<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <a href="{{ route('wards.index') }}" class="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">&larr; Back to Ward Grid</a>
                <h1 class="text-2xl font-black text-slate-900 dark:text-white mt-1">Shift Handover Board</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">Active inpatients, latest vitals flags, and active medication orders</p>
            </div>
            <form method="POST" action="{{ route('wards.handover.takeover') }}">
                @csrf
                <button type="submit" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm transition">
                    Acknowledge &amp; Take Over Shift as {{ auth()->user()->name }}
                </button>
            </form>
        </div>
    </x-slot>

    <div class="space-y-5">
        @if(session('success'))
            <div role="status" class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($admissions as $adm)
                @php
                    $v = $adm->vitals->first();
                    $fever = $v && $v->temperature >= 38.0;
                    $hypoxia = $v && $v->spo2 && $v->spo2 < 94;
                @endphp
                <article class="bg-white dark:bg-slate-900 border {{ ($fever || $hypoxia) ? 'border-rose-400 dark:border-rose-600 ring-1 ring-rose-200 dark:ring-rose-900/50' : 'border-slate-200 dark:border-slate-800' }} rounded-2xl p-5 shadow-sm space-y-4">
                    <div class="flex justify-between items-start gap-2">
                        <div>
                            <h2 class="text-base font-black text-slate-900 dark:text-white">{{ $adm->patient->name ?? 'Patient' }}</h2>
                            <span class="text-xs text-blue-700 dark:text-blue-400 font-bold">{{ $adm->bed->ward->name ?? 'Ward' }} &bull; Bed {{ $adm->bed->bed_number ?? '-' }}</span>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                            Nurse: {{ $adm->nurseInCharge->name ?? 'Unassigned' }}
                        </span>
                    </div>

                    @if($fever || $hypoxia)
                        <div role="alert" class="px-3 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-bold">
                            Clinical Alert: {{ $fever ? 'Elevated Temperature' : '' }}{{ ($fever && $hypoxia) ? ' • ' : '' }}{{ $hypoxia ? 'Low SpO2 (<94%)' : '' }}
                        </div>
                    @endif

                    <div class="grid grid-cols-4 gap-2 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 p-3 rounded-xl text-center text-xs">
                        <div>
                            <span class="text-[10px] font-semibold uppercase text-slate-500 dark:text-slate-400 block">Temp</span>
                            <strong class="text-sm {{ $fever ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white' }}">{{ $v->temperature ?? '-' }}°C</strong>
                        </div>
                        <div>
                            <span class="text-[10px] font-semibold uppercase text-slate-500 dark:text-slate-400 block">BP</span>
                            <strong class="text-sm text-slate-900 dark:text-white">{{ $v && $v->systolic_bp ? $v->systolic_bp . '/' . $v->diastolic_bp : '-' }}</strong>
                        </div>
                        <div>
                            <span class="text-[10px] font-semibold uppercase text-slate-500 dark:text-slate-400 block">Pulse</span>
                            <strong class="text-sm text-slate-900 dark:text-white">{{ $v->pulse_rate ?? '-' }}</strong>
                        </div>
                        <div>
                            <span class="text-[10px] font-semibold uppercase text-slate-500 dark:text-slate-400 block">SpO2</span>
                            <strong class="text-sm {{ $hypoxia ? 'text-amber-600 dark:text-amber-400' : 'text-blue-700 dark:text-blue-400' }}">{{ $v && $v->spo2 ? $v->spo2 . '%' : '-' }}</strong>
                        </div>
                    </div>

                    <div>
                        <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Active Medications</span>
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            @forelse($adm->medications as $m)
                                <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300">
                                    {{ $m->drug_name }} ({{ $m->dosage }} {{ $m->route }})
                                </span>
                            @empty
                                <span class="text-xs text-slate-500 italic">No active scheduled medications</span>
                            @endforelse
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-100 dark:border-slate-800 text-right">
                        <a href="{{ route('wards.chart', $adm->id) }}" class="text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline">
                            Open Inpatient Chart &rarr;
                        </a>
                    </div>
                </article>
            @empty
                <div class="md:col-span-2 p-10 text-center bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl text-slate-500 dark:text-slate-400 text-sm">
                    All inpatient beds are currently vacant.
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>

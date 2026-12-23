<x-app-layout>
    <div class="space-y-6" x-data="{ 
        tab: 'vitals', 
        vitalModal: false, 
        soapModal: false, 
        medModal: false, 
        careModal: false, labModal: false 
    }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <a href="{{ route('wards.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-300">← Back to Wards</a>
                <h1 class="text-xl font-black text-slate-900 dark:text-white mt-1">📋 Inpatient Clinical File</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="vitalModal = true" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-blue-600 text-white shadow">+ Log Vitals</button>
                <button type="button" @click="soapModal = true" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-800 text-white border border-slate-700 shadow">+ SOAP Note</button>
                <button type="button" @click="medModal = true" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-600 text-white shadow">+ Medication</button>
                <button type="button" @click="careModal = true" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-indigo-600 text-white shadow">+ Nursing Care</button>
				<button type="button" @click="labModal = true" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-purple-600 text-white shadow">+ Order Lab</button>
            </div>
        </div>

        @if(session('success'))
            <div role="status" class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs font-semibold">{{ session('success') }}</div>
        @endif

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 grid grid-cols-2 md:grid-cols-4 gap-4 text-xs">
            <div><span class="text-slate-500 font-bold uppercase text-[10px]">Patient</span><p class="font-black text-slate-900 dark:text-white text-sm truncate">{{ $admission->patient->name }}</p></div>
            <div><span class="text-slate-500 font-bold uppercase text-[10px]">Location</span><p class="font-bold text-slate-900 dark:text-white">{{ $admission->bed->ward->name }} - <span class="text-blue-500">Bed {{ $admission->bed->bed_number }}</span></p></div>
            <div><span class="text-slate-500 font-bold uppercase text-[10px]">Admitted</span><p class="font-semibold text-slate-900 dark:text-white">{{ $admission->admission_date->format('d M, H:i') }}</p></div>
            <div><span class="text-slate-500 font-bold uppercase text-[10px]">Diagnosis</span><p class="font-medium text-slate-700 dark:text-slate-300 truncate">{{ $admission->admission_reason ?? 'General Admission' }}</p></div>
        </div>
        <div class="flex border-b border-slate-200 dark:border-slate-800 gap-4 text-xs font-bold overflow-x-auto">
            <button type="button" @click="tab = 'vitals'" :class="tab === 'vitals' ? 'border-b-2 border-blue-500 text-blue-500 pb-2' : 'text-slate-500 pb-2'">🌡️ Vitals ({{ $admission->vitals->count() }})</button>
            <button type="button" @click="tab = 'mar'" :class="tab === 'mar' ? 'border-b-2 border-blue-500 text-blue-500 pb-2' : 'text-slate-500 pb-2'">💊 MAR Sheet ({{ $admission->medications->count() }})</button>
            <button type="button" @click="tab = 'soap'" :class="tab === 'soap' ? 'border-b-2 border-blue-500 text-blue-500 pb-2' : 'text-slate-500 pb-2'">🩺 SOAP Notes ({{ $admission->wardNotes->count() }})</button>
            <button type="button" @click="tab = 'nursing'" :class="tab === 'nursing' ? 'border-b-2 border-blue-500 text-blue-500 pb-2' : 'text-slate-500 pb-2'">👩‍⚕️ Nursing Care ({{ $admission->nursingAssessments->count() }})</button>
			<button type="button" @click="tab = 'labs'" :class="tab === 'labs' ? 'border-b-2 border-blue-500 text-blue-500 pb-2' : 'text-slate-500 pb-2'">🔬 Investigations ({{ $admission->labRequests->count() }})</button>
        </div>

        <div x-show="tab === 'vitals'" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-x-auto shadow-sm">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 uppercase text-[10px]">
                    <tr><th class="p-3">Time</th><th class="p-3">Temp</th><th class="p-3">BP</th><th class="p-3">Pulse</th><th class="p-3">Resp</th><th class="p-3">SpO2</th><th class="p-3">Nurse</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-800 dark:text-slate-200">
                    @forelse($admission->vitals as $v)
                        <tr>
                            <td class="p-3 text-slate-500">{{ $v->recorded_at->format('M d, H:i') }}</td>
                            <td class="p-3 font-bold {{ $v->temperature >= 38.0 ? 'text-rose-500' : '' }}">{{ $v->temperature ?? '-' }}°C</td>
                            <td class="p-3 font-bold">{{ $v->systolic_bp ? $v->systolic_bp . '/' . $v->diastolic_bp : '-' }}</td>
                            <td class="p-3">{{ $v->pulse_rate ?? '-' }}</td>
                            <td class="p-3">{{ $v->respiratory_rate ?? '-' }}</td>
                            <td class="p-3 font-bold text-blue-500">{{ $v->spo2 ? $v->spo2 . '%' : '-' }}</td>
                            <td class="p-3 text-slate-400">{{ $v->recordedBy->name ?? 'Staff' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-4 text-center text-slate-400">No vitals logged yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div x-show="tab === 'mar'" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-x-auto shadow-sm">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 uppercase text-[10px]">
                    <tr><th class="p-3">Medication</th><th class="p-3">Dose</th><th class="p-3">Route</th><th class="p-3">Frequency</th><th class="p-3">Prescriber</th><th class="p-3 text-right">Sign-off</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-800 dark:text-slate-200">
                    @forelse($admission->medications as $m)
                        <tr>
                            <td class="p-3 font-black text-slate-900 dark:text-white">{{ $m->drug_name }}</td>
                            <td class="p-3">{{ $m->dosage }}</td>
                            <td class="p-3 font-bold text-slate-500">{{ $m->route }}</td>
                            <td class="p-3 text-blue-500 font-bold">{{ $m->frequency }}</td>
                            <td class="p-3 text-slate-400">{{ $m->prescriber->name ?? 'Clinician' }}</td>
                            <td class="p-3 text-right">
                                <form method="POST" action="{{ route('wards.meds.administer', $m->id) }}" class="inline-flex gap-1">
                                    @csrf
                                    <button type="submit" name="status" value="given" class="px-2 py-1 bg-emerald-600 hover:bg-emerald-500 text-white rounded text-[10px] font-bold">✓ Given</button>
                                    <button type="submit" name="status" value="omitted" class="px-2 py-1 bg-rose-600 hover:bg-rose-500 text-white rounded text-[10px] font-bold">✗ Omit</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-4 text-center text-slate-400">No medications charted.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div x-show="tab === 'soap'" class="space-y-3">
            @forelse($admission->wardNotes as $note)
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 text-xs space-y-2">
                    <div class="flex justify-between border-b border-slate-100 dark:border-slate-800 pb-2"><span class="font-bold text-blue-500">Dr. {{ $note->clinician->name ?? 'Clinician' }}</span><span class="text-slate-400">{{ $note->rounded_at->format('d M, H:i') }}</span></div>
                    <div class="grid grid-cols-2 gap-2 text-slate-700 dark:text-slate-300"><p><b>S:</b> {{ $note->subjective ?: '-' }}</p><p><b>O:</b> {{ $note->objective ?: '-' }}</p><p><b>A:</b> {{ $note->assessment ?: '-' }}</p><p><b>P:</b> {{ $note->plan ?: '-' }}</p></div>
                </div>
            @empty
                <div class="p-6 text-center text-slate-400 text-xs bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl">No SOAP notes recorded.</div>
            @endforelse
        </div>
        <div x-show="tab === 'nursing'" class="space-y-3">
            @forelse($admission->nursingAssessments as $n)
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 text-xs space-y-2">
                    <div class="flex justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                        <span class="font-bold text-indigo-500">Nurse: {{ $n->nurse->name ?? 'Staff Nurse' }}</span>
                        <span class="text-slate-400">{{ $n->assessed_at->format('d M, H:i') }}</span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 bg-slate-50 dark:bg-slate-800/40 p-2.5 rounded-xl">
                        <div><span class="text-slate-400">Fluid In:</span> <b class="text-emerald-500">{{ $n->fluid_intake_ml ? $n->fluid_intake_ml . 'ml' : '—' }}</b></div>
                        <div><span class="text-slate-400">Fluid Out:</span> <b class="text-amber-500">{{ $n->fluid_output_ml ? $n->fluid_output_ml . 'ml' : '—' }}</b></div>
                        <div><span class="text-slate-400">Fall Risk:</span> <b class="text-slate-900 dark:text-white">{{ $n->fall_risk_score ?? '—' }}</b></div>
                        <div><span class="text-slate-400">Braden Score:</span> <b class="text-slate-900 dark:text-white">{{ $n->pressure_ulcer_score ?? '—' }}</b></div>
                    </div>
                    @if($n->nursing_care_plan)<p class="text-slate-700 dark:text-slate-300"><b>Plan:</b> {{ $n->nursing_care_plan }}</p>@endif
                    @if($n->shift_handover_notes)<p class="text-slate-500"><b>Handover:</b> {{ $n->shift_handover_notes }}</p>@endif
                </div>
            @empty
                <div class="p-6 text-center text-slate-400 text-xs bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl">No nursing care logs entered.</div>
            @endforelse
        </div>

        @include('wards.labs_section')
        <!-- Modals -->
        <div x-cloak x-show="vitalModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60">
            <div @click.away="vitalModal = false" class="w-full max-w-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 space-y-3 text-xs">
                <h3 class="font-bold text-slate-900 dark:text-white">Record Vitals</h3>
                <form method="POST" action="{{ route('wards.vitals.store', $admission->id) }}" class="space-y-2">
                    @csrf
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" step="0.1" name="temperature" placeholder="Temp °C" class="bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none">
                        <input type="number" name="pulse_rate" placeholder="Pulse bpm" class="bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none">
                        <input type="number" name="systolic_bp" placeholder="Sys BP" class="bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none">
                        <input type="number" name="diastolic_bp" placeholder="Dia BP" class="bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none">
                        <input type="number" name="respiratory_rate" placeholder="Resp Rate" class="bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none">
                        <input type="number" name="spo2" placeholder="SpO2 %" class="bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none">
                    </div>
                    <div class="flex justify-end gap-2 pt-2"><button type="button" @click="vitalModal = false" class="text-slate-400">Cancel</button><button type="submit" class="px-3 py-1.5 bg-blue-600 rounded-lg font-bold text-white">Save</button></div>
                </form>
            </div>
        </div>

        <div x-cloak x-show="soapModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60">
            <div @click.away="soapModal = false" class="w-full max-w-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 space-y-3 text-xs">
                <h3 class="font-bold text-slate-900 dark:text-white">SOAP Round Note</h3>
                <form method="POST" action="{{ route('wards.notes.store', $admission->id) }}" class="space-y-2">
                    @csrf
                    <textarea name="subjective" placeholder="Subjective (S)..." rows="1" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none"></textarea>
                    <textarea name="objective" placeholder="Objective (O)..." rows="1" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none"></textarea>
                    <input type="text" name="assessment" placeholder="Assessment (A)..." class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none">
                    <textarea name="plan" placeholder="Plan (P)..." rows="1" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none"></textarea>
                    <div class="flex justify-end gap-2 pt-2"><button type="button" @click="soapModal = false" class="text-slate-400">Cancel</button><button type="submit" class="px-3 py-1.5 bg-blue-600 rounded-lg font-bold text-white">Save</button></div>
                </form>
            </div>
        </div>

        <div x-cloak x-show="medModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60">
            <div @click.away="medModal = false" class="w-full max-w-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 space-y-3 text-xs">
                <h3 class="font-bold text-slate-900 dark:text-white">Add Medication</h3>
                <form method="POST" action="{{ route('wards.medications.store', $admission->id) }}" class="space-y-2">
                    @csrf
                    <input type="text" name="drug_name" required placeholder="Drug name" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none">
                    <div class="grid grid-cols-3 gap-2">
                        <input type="text" name="dosage" required placeholder="Dose (1g)" class="bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none">
                        <select name="route" class="bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none"><option>IV</option><option>Oral</option><option>IM</option></select>
                        <select name="frequency" class="bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none"><option>OD</option><option>BD</option><option>TDS</option><option>QDS</option><option>STAT</option></select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2"><button type="button" @click="medModal = false" class="text-slate-400">Cancel</button><button type="submit" class="px-3 py-1.5 bg-emerald-600 rounded-lg font-bold text-white">Add</button></div>
                </form>
            </div>
        </div>

        <div x-cloak x-show="careModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60">
            <div @click.away="careModal = false" class="w-full max-w-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 space-y-3 text-xs">
                <h3 class="font-bold text-slate-900 dark:text-white">Nursing Care & Fluid Balance</h3>
                <form method="POST" action="{{ route('wards.nursing.store', $admission->id) }}" class="space-y-2">
                    @csrf
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" name="fluid_intake_ml" placeholder="Fluid In (ml)" class="bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none">
                        <input type="number" name="fluid_output_ml" placeholder="Fluid Out (ml)" class="bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none">
                        <input type="number" name="fall_risk_score" placeholder="Fall Risk (Morse)" class="bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none">
                        <input type="number" name="pressure_ulcer_score" placeholder="Braden Score" class="bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none">
                    </div>
                    <textarea name="nursing_care_plan" placeholder="Nursing Care Plan / Interventions..." rows="2" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-2 text-slate-900 dark:text-white outline-none"></textarea>
                    <div class="flex justify-end gap-2 pt-2"><button type="button" @click="careModal = false" class="text-slate-400">Cancel</button><button type="submit" class="px-3 py-1.5 bg-indigo-600 rounded-lg font-bold text-white">Save</button></div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>

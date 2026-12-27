<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <a href="{{ route('triage.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6] hover:underline mb-1">
                    <x-icon name="arrow-left" class="w-3.5 h-3.5" />
                    Back to Triage Queue
                </a>
                <h1 class="hms-page-title">Triage Assessment &mdash; {{ $encounter->patient->name }}</h1>
                <p class="text-xs font-mono text-slate-500 dark:text-slate-400 mt-1">{{ $encounter->encounter_number }} &bull; {{ $encounter->type }}</p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-5">
        @if($errors->any())
            <div role="alert" class="hms-alert-error">
                <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <div class="hms-card p-5 grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Patient Number</span>
                <strong class="font-mono text-slate-900 dark:text-white">{{ $encounter->patient->patient_number }}</strong>
            </div>
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Gender / Age</span>
                <strong class="text-slate-900 dark:text-white">
                    {{ $encounter->patient->gender }}
                    @if($encounter->patient->dob)
                        ({{ \Carbon\Carbon::parse($encounter->patient->dob)->age }} yrs)
                    @endif
                </strong>
            </div>
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Allergies</span>
                <strong class="{{ $encounter->patient->allergies ? 'text-[#D32F2F] dark:text-red-400' : 'text-slate-600 dark:text-slate-300' }}">
                    {{ $encounter->patient->allergies ?: 'None reported' }}
                </strong>
            </div>
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Visit Type</span>
                <span class="{{ $encounter->type === 'ER' ? 'hms-badge-danger' : 'hms-badge-blue' }} mt-0.5">{{ $encounter->type }}</span>
            </div>
        </div>

        <form method="POST" action="{{ route('triage.store', $encounter->id) }}" class="hms-card p-6 space-y-6">
            @csrf

            <div>
                <h2 class="hms-section-title text-sm uppercase tracking-wider text-slate-500 mb-3">Vital Signs Intake</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="t-bp" class="hms-label">Blood Pressure (mmHg)</label>
                        <input id="t-bp" type="text" name="bp" value="{{ old('bp') }}" placeholder="120/80" class="hms-input">
                    </div>
                    <div>
                        <label for="t-temp" class="hms-label">Temperature (°C)</label>
                        <input id="t-temp" type="number" step="0.1" name="temp" value="{{ old('temp') }}" placeholder="36.5" class="hms-input">
                    </div>
                    <div>
                        <label for="t-pulse" class="hms-label">Pulse Rate (bpm)</label>
                        <input id="t-pulse" type="number" name="pulse" value="{{ old('pulse') }}" placeholder="72" class="hms-input">
                    </div>
                    <div>
                        <label for="t-spo2" class="hms-label">SpO2 (%)</label>
                        <input id="t-spo2" type="number" name="spo2" value="{{ old('spo2') }}" placeholder="98" class="hms-input">
                    </div>
                    <div>
                        <label for="t-weight" class="hms-label">Weight (kg)</label>
                        <input id="t-weight" type="number" step="0.1" name="weight" value="{{ old('weight') }}" placeholder="70" class="hms-input">
                    </div>
                    <div>
                        <label for="t-height" class="hms-label">Height (cm)</label>
                        <input id="t-height" type="number" step="0.1" name="height" value="{{ old('height') }}" placeholder="170" class="hms-input">
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <div>
                    <label for="t-priority" class="hms-label">Triage Priority Level *</label>
                    <select id="t-priority" name="priority" required class="hms-select font-semibold">
                        <option value="Standard" selected>Standard (Routine OPD)</option>
                        <option value="Urgent">Urgent (Requires prompt attention)</option>
                        <option value="Very Urgent">Very Urgent (Severe symptoms)</option>
                        <option value="Emergency">Emergency (Immediate resuscitation)</option>
                        <option value="Non-Urgent">Non-Urgent (Minor illness / refill)</option>
                    </select>
                </div>

                <div>
                    <label for="t-complaint" class="hms-label">Chief Complaint / Primary Symptoms *</label>
                    <textarea id="t-complaint" name="chief_complaint" rows="3" required placeholder="Describe what brought the patient in today..." class="hms-input">{{ old('chief_complaint') }}</textarea>
                </div>
            </div>

            <div class="flex items-center justify-between pt-4 border-t border-slate-200 dark:border-[#24324B]">
                <a href="{{ route('triage.index') }}" class="hms-btn-secondary">Cancel</a>
                <button type="submit" class="hms-btn-teal py-2.5 px-6 text-sm">
                    Save Vitals &amp; Send to Doctor
                    <x-icon name="arrow-right" class="w-4 h-4" />
                </button>
            </div>
        </form>
    </div>
</x-app-layout>

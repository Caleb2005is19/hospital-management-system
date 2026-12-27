<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="hms-page-title">Reception &amp; Patient Registration</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Search returning patients, register new walk-ins, and queue visits for triage
                </p>
            </div>
            <a href="{{ route('ehr.index') }}" class="hms-btn-secondary self-start sm:self-auto">
                <x-icon name="folder-heart" class="w-4 h-4" />
                Medical Records Archive
            </a>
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
            <!-- Search & Patient Directory -->
            <section class="lg:col-span-2 hms-card overflow-hidden">
                <div class="p-5 border-b border-slate-200 dark:border-[#24324B] space-y-4">
                    <h2 class="hms-section-title text-base">Existing Patients</h2>
                    <form method="GET" action="{{ route('patients.index') }}" class="flex flex-col sm:flex-row gap-2" role="search">
                        <div class="relative flex-1">
                            <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <label for="patient-search" class="sr-only">Search by Name, Phone, National ID, or Patient Number</label>
                            <input id="patient-search" type="search" name="search" value="{{ $query }}"
                                   placeholder="Search by Name, Phone, National ID, or PT-XXXX..."
                                   class="hms-input pl-10">
                        </div>
                        <div class="flex gap-2 shrink-0">
                            <button type="submit" class="hms-btn-primary px-5">Search</button>
                            @if($query)
                                <a href="{{ route('patients.index') }}" class="hms-btn-secondary">Clear</a>
                            @endif
                        </div>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr>
                                <th scope="col" class="hms-th">Patient</th>
                                <th scope="col" class="hms-th">Contact</th>
                                <th scope="col" class="hms-th">Gender / Age</th>
                                <th scope="col" class="hms-th text-right">Queue Visit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                            @forelse($patients as $patient)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70 transition">
                                    <td class="hms-td">
                                        <span class="font-semibold text-slate-900 dark:text-white block">{{ $patient->name }}</span>
                                        <span class="text-xs font-mono font-semibold text-[#1976D2] dark:text-[#64B5F6]">{{ $patient->patient_number }}</span>
                                        @if($patient->national_id)
                                            <span class="text-xs text-slate-500 block">ID: {{ $patient->national_id }}</span>
                                        @endif
                                    </td>
                                    <td class="hms-td font-mono text-xs tabular-nums">{{ $patient->phone }}</td>
                                    <td class="hms-td text-xs">
                                        {{ $patient->gender }}
                                        @if($patient->dob)
                                            <span class="text-slate-500">({{ \Carbon\Carbon::parse($patient->dob)->age }} yrs)</span>
                                        @endif
                                    </td>
                                    <td class="hms-td text-right">
                                        <form method="POST" action="{{ route('patients.encounter', $patient->id) }}" class="inline-flex items-center justify-end gap-1.5">
                                            @csrf
                                            <label for="enc-type-{{ $patient->id }}" class="sr-only">Encounter type for {{ $patient->name }}</label>
                                            <select id="enc-type-{{ $patient->id }}" name="encounter_type" class="hms-select py-1.5 px-2.5 text-xs w-auto">
                                                <option value="OPD">OPD</option>
                                                <option value="IPD">IPD</option>
                                                <option value="ER">ER</option>
                                            </select>
                                            <button type="submit" class="hms-btn-teal py-1.5 px-3">
                                                <x-icon name="plus" class="w-3.5 h-3.5" />
                                                New Visit
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                        No patients found. Register a new patient using the intake form.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($patients->hasPages())
                    <div class="px-5 py-3.5 border-t border-slate-200 dark:border-[#24324B]">
                        {{ $patients->links() }}
                    </div>
                @endif
            </section>

            <!-- Register New Patient Form -->
            <section class="hms-card p-6 space-y-4">
                <div>
                    <h2 class="hms-section-title text-base">Register New Patient</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Creates a unique PT-ID and queues straight for triage</p>
                </div>

                <form method="POST" action="{{ route('patients.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="reg-name" class="hms-label">Full Name *</label>
                        <input id="reg-name" type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Jane Chebet" class="hms-input">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="reg-nid" class="hms-label">National ID</label>
                            <input id="reg-nid" type="text" name="national_id" value="{{ old('national_id') }}" class="hms-input">
                        </div>
                        <div>
                            <label for="reg-phone" class="hms-label">Phone *</label>
                            <input id="reg-phone" type="tel" name="phone" value="{{ old('phone') }}" required placeholder="+254..." class="hms-input">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="reg-gender" class="hms-label">Gender *</label>
                            <select id="reg-gender" name="gender" required class="hms-select">
                                <option value="Male" @selected(old('gender') === 'Male')>Male</option>
                                <option value="Female" @selected(old('gender') === 'Female')>Female</option>
                                <option value="Other" @selected(old('gender') === 'Other')>Other</option>
                            </select>
                        </div>
                        <div>
                            <label for="reg-dob" class="hms-label">Date of Birth</label>
                            <input id="reg-dob" type="date" name="dob" value="{{ old('dob') }}" class="hms-input">
                        </div>
                    </div>

                    <div>
                        <label for="reg-type" class="hms-label">Visit Type *</label>
                        <select id="reg-type" name="encounter_type" required class="hms-select font-semibold text-[#1565C0] dark:text-[#64B5F6]">
                            <option value="OPD" @selected(old('encounter_type') === 'OPD')>OPD (Outpatient)</option>
                            <option value="ER" @selected(old('encounter_type') === 'ER')>ER (Emergency)</option>
                            <option value="IPD" @selected(old('encounter_type') === 'IPD')>IPD (Inpatient Direct)</option>
                        </select>
                    </div>

                    <div>
                        <label for="reg-address" class="hms-label">Residential Address</label>
                        <input id="reg-address" type="text" name="address" value="{{ old('address') }}" placeholder="e.g. Westlands, Nairobi" class="hms-input">
                    </div>

                    <div>
                        <label for="reg-allergies" class="hms-label">Known Allergies</label>
                        <input id="reg-allergies" type="text" name="allergies" value="{{ old('allergies') }}" placeholder="e.g. Penicillin, Sulfa drugs" class="hms-input">
                    </div>

                    <fieldset class="pt-3 border-t border-slate-200 dark:border-[#24324B] space-y-2">
                        <legend class="text-xs font-bold uppercase tracking-wider text-slate-500">Next of Kin</legend>
                        <div class="grid grid-cols-2 gap-2">
                            <input aria-label="Next of kin name" type="text" name="next_of_kin_name" value="{{ old('next_of_kin_name') }}" placeholder="Contact Name" class="hms-input text-xs py-2">
                            <input aria-label="Next of kin phone" type="tel" name="next_of_kin_phone" value="{{ old('next_of_kin_phone') }}" placeholder="Contact Phone" class="hms-input text-xs py-2">
                        </div>
                    </fieldset>

                    <button type="submit" class="hms-btn-primary w-full py-2.5 text-sm">
                        <x-icon name="user-plus" class="w-4 h-4" />
                        Register &amp; Queue for Triage
                    </button>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>

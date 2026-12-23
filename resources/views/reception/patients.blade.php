<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-slate-900 dark:text-white">
                    Reception &amp; Patient Registration
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Search returning patients, register new walk-ins, and queue visits for triage
                </p>
            </div>
            <a href="{{ route('ehr.index') }}"
               class="self-start sm:self-auto inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-900 dark:bg-slate-800 hover:bg-slate-800 dark:hover:bg-slate-700 text-white text-xs font-bold transition shadow-sm">
                Medical Records Archive &rarr;
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">

        @if(session('message'))
            <div role="status" class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 px-4 py-3 rounded-r-xl text-sm font-medium shadow-sm">
                {{ session('message') }}
            </div>
        @endif

        @if($errors->any())
            <div role="alert" class="bg-rose-50 border-l-4 border-rose-500 text-rose-800 px-4 py-3 rounded-r-xl text-sm font-medium shadow-sm">
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Clean 2 + 1 Responsive Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

            <!-- LEFT: Search & Patient Directory (2 cols) -->
            <section aria-labelledby="patient-search-heading" class="lg:col-span-2 bg-white dark:bg-slate-900 p-6 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-800">
                <h2 id="patient-search-heading" class="text-base font-bold text-slate-900 dark:text-white mb-4">
                    Search Existing Patients
                </h2>

                <form method="GET" action="{{ route('patients.index') }}" class="flex flex-col sm:flex-row gap-2 mb-6" role="search">
                    <label for="patient-search" class="sr-only">Search by National ID, Name, Phone, or Patient Number</label>
                    <input id="patient-search" type="search" name="search" value="{{ $query }}"
                           placeholder="Search by Name, Phone, National ID, or PT-XXXX..."
                           class="w-full border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                    <div class="flex gap-2 shrink-0">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-5 py-2.5 rounded-xl text-sm transition">
                            Search
                        </button>
                        @if($query)
                            <a href="{{ route('patients.index') }}" class="bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold px-4 py-2.5 rounded-xl text-sm transition inline-flex items-center">
                                Clear
                            </a>
                        @endif
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 uppercase text-xs font-bold">
                            <tr>
                                <th scope="col" class="py-3 px-4 text-left">Patient</th>
                                <th scope="col" class="py-3 px-4 text-left">Contact</th>
                                <th scope="col" class="py-3 px-4 text-left">Gender / Age</th>
                                <th scope="col" class="py-3 px-4 text-right">Queue Visit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($patients as $patient)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="py-3.5 px-4">
                                        <span class="font-bold text-slate-900 dark:text-white block">{{ $patient->name }}</span>
                                        <span class="text-xs font-mono font-semibold text-blue-600 dark:text-blue-400">{{ $patient->patient_number }}</span>
                                        @if($patient->national_id)
                                            <span class="text-xs text-slate-500 block">ID: {{ $patient->national_id }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-700 dark:text-slate-300 font-mono text-xs">
                                        {{ $patient->phone }}
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-700 dark:text-slate-300 text-xs">
                                        {{ $patient->gender }}
                                        @if($patient->dob)
                                            <span class="text-slate-500">({{ \Carbon\Carbon::parse($patient->dob)->age }} yrs)</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <form method="POST" action="{{ route('patients.encounter', $patient->id) }}" class="inline-flex items-center justify-end gap-1.5">
                                            @csrf
                                            <label for="enc-type-{{ $patient->id }}" class="sr-only">Encounter type for {{ $patient->name }}</label>
                                            <select id="enc-type-{{ $patient->id }}" name="encounter_type" class="text-xs border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 rounded-lg py-1.5 px-2 text-slate-900 dark:text-white">
                                                <option value="OPD">OPD</option>
                                                <option value="IPD">IPD</option>
                                                <option value="ER">ER</option>
                                            </select>
                                            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-3 py-1.5 rounded-lg transition whitespace-nowrap">
                                                + New Visit
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-10 text-center text-slate-500 dark:text-slate-400">
                                        No patients found. Register a new patient using the intake form.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $patients->links() }}
                </div>
            </section>

            <!-- RIGHT: Register New Patient Form (1 col) -->
            <section aria-labelledby="new-patient-heading" class="bg-white dark:bg-slate-900 p-6 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-800">
                <h2 id="new-patient-heading" class="text-base font-bold text-slate-900 dark:text-white mb-4">
                    Register New Patient
                </h2>

                <form method="POST" action="{{ route('patients.store') }}" class="space-y-4 text-sm">
                    @csrf
                    <div>
                        <label for="reg-name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Full Name *</label>
                        <input id="reg-name" type="text" name="name" value="{{ old('name') }}" required
                               class="w-full border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 rounded-xl p-2.5 text-sm text-slate-900 dark:text-white focus:ring-blue-500">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="reg-nid" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">National ID</label>
                            <input id="reg-nid" type="text" name="national_id" value="{{ old('national_id') }}"
                                   class="w-full border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 rounded-xl p-2.5 text-sm text-slate-900 dark:text-white">
                        </div>
                        <div>
                            <label for="reg-phone" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Phone *</label>
                            <input id="reg-phone" type="tel" name="phone" value="{{ old('phone') }}" required
                                   class="w-full border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 rounded-xl p-2.5 text-sm text-slate-900 dark:text-white">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="reg-gender" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Gender *</label>
                            <select id="reg-gender" name="gender" required
                                    class="w-full border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 rounded-xl p-2.5 text-sm text-slate-900 dark:text-white">
                                <option value="Male" @selected(old('gender') === 'Male')>Male</option>
                                <option value="Female" @selected(old('gender') === 'Female')>Female</option>
                                <option value="Other" @selected(old('gender') === 'Other')>Other</option>
                            </select>
                        </div>
                        <div>
                            <label for="reg-dob" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Date of Birth</label>
                            <input id="reg-dob" type="date" name="dob" value="{{ old('dob') }}"
                                   class="w-full border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 rounded-xl p-2.5 text-sm text-slate-900 dark:text-white">
                        </div>
                    </div>

                    <div>
                        <label for="reg-type" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Visit Type *</label>
                        <select id="reg-type" name="encounter_type" required
                                class="w-full border-blue-300 dark:border-blue-700 rounded-xl p-2.5 text-sm bg-blue-50 dark:bg-blue-950/40 font-bold text-blue-800 dark:text-blue-200">
                            <option value="OPD" @selected(old('encounter_type') === 'OPD')>OPD (Outpatient)</option>
                            <option value="ER" @selected(old('encounter_type') === 'ER')>ER (Emergency)</option>
                            <option value="IPD" @selected(old('encounter_type') === 'IPD')>IPD (Inpatient Direct)</option>
                        </select>
                    </div>

                    <div>
                        <label for="reg-address" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Residential Address</label>
                        <input id="reg-address" type="text" name="address" value="{{ old('address') }}" placeholder="e.g. Westlands, Nairobi"
                               class="w-full border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 rounded-xl p-2.5 text-sm text-slate-900 dark:text-white">
                    </div>

                    <div>
                        <label for="reg-allergies" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Known Allergies</label>
                        <input id="reg-allergies" type="text" name="allergies" value="{{ old('allergies') }}" placeholder="e.g. Penicillin, Nuts"
                               class="w-full border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 rounded-xl p-2.5 text-sm text-slate-900 dark:text-white">
                    </div>

                    <fieldset class="pt-3 border-t border-slate-200 dark:border-slate-800 space-y-2">
                        <legend class="text-xs font-bold uppercase tracking-wider text-slate-500">Next of Kin</legend>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label for="reg-kin-name" class="sr-only">Next of kin name</label>
                                <input id="reg-kin-name" type="text" name="next_of_kin_name" value="{{ old('next_of_kin_name') }}" placeholder="Contact Name"
                                       class="w-full border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 rounded-xl p-2 text-xs text-slate-900 dark:text-white">
                            </div>
                            <div>
                                <label for="reg-kin-phone" class="sr-only">Next of kin phone</label>
                                <input id="reg-kin-phone" type="tel" name="next_of_kin_phone" value="{{ old('next_of_kin_phone') }}" placeholder="Contact Phone"
                                       class="w-full border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 rounded-xl p-2 text-xs text-slate-900 dark:text-white">
                            </div>
                        </div>
                    </fieldset>

                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm py-3 rounded-xl transition shadow-sm">
                        Register &amp; Queue for Triage
                    </button>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>

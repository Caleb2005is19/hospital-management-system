<x-app-layout>
    <div class="space-y-6" x-data="{ admitModal: false, selectedBed: null, selectedBedNumber: '', transferModal: false, transferAdmissionId: null, transferPatientName: '' }">

        <!-- Top Header & Stats -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-black text-slate-900 dark:text-white flex items-center gap-2">
                    <span>🛏️</span> Ward & Bed Management
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Live ward census, bed allocation, and inpatient discharge tracking
                </p>
            </div>

            <!-- Quick Summary Badges -->
            <a href="{{ route('wards.handover') }}" class="px-3.5 py-2 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 border border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300 text-xs font-bold hover:bg-indigo-100 dark:hover:bg-indigo-900 transition">Handover Board &rarr;</a>
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 text-xs font-bold">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Available
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-400 text-xs font-bold">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span> Occupied
                </span>
            </div>
        </div>

        @include("wards.census_strip")

        <!-- Feedback Messages -->
        @if(session('success'))
            <div role="status" class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs font-semibold">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div role="alert" class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-semibold">
                {{ session('error') }}
            </div>
        @endif

        <!-- Wards List -->
        <div class="space-y-6">
            @foreach($wards as $ward)
                @php
                    $totalBeds = $ward->beds->count();
                    $occupiedCount = $ward->beds->where('status', 'occupied')->count();
                    $availableCount = $totalBeds - $occupiedCount;
                @endphp
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800/80 rounded-2xl p-5 shadow-sm space-y-4">
                    <!-- Ward Bar -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800 gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ $ward->name }}</h2>
                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold uppercase tracking-wider bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 text-blue-600 dark:text-blue-400">
                                    {{ $ward->type }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">Rate: KES {{ number_format($ward->daily_rate, 2) }} / night</p>
                        </div>
                        <div class="text-xs font-semibold text-slate-600 dark:text-slate-400">
                            Occupancy: <span class="text-slate-900 dark:text-white font-bold">{{ $occupiedCount }}/{{ $totalBeds }}</span> 
                            ({{ $availableCount }} vacant)
                        </div>
                    </div>

                    <!-- Beds Grid -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
                        @foreach($ward->beds as $bed)
                            @php $isOccupied = $bed->status === 'occupied'; @endphp
                            <div class="p-3.5 rounded-xl border transition {{ $isOccupied ? 'bg-rose-50/50 dark:bg-rose-950/20 border-rose-200 dark:border-rose-900/60' : 'bg-emerald-50/40 dark:bg-emerald-950/20 border-emerald-200 dark:border-emerald-900/60' }}">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-black {{ $isOccupied ? 'text-rose-700 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' }}">
                                        {{ $bed->bed_number }}
                                    </span>
                                    <span class="w-2 h-2 rounded-full {{ $isOccupied ? 'bg-rose-500 ring-2 ring-rose-300 dark:ring-rose-900' : 'bg-emerald-500' }}"></span>
                                </div>

                                @if($isOccupied && $bed->currentAdmission)
                                    <div class="mt-2 space-y-1">
                                        <p class="text-[11px] font-bold text-slate-900 dark:text-white truncate">
                                            {{ $bed->currentAdmission->patient->name ?? 'Patient' }}
                                        </p>
                                        <p class="text-[10px] text-slate-500 dark:text-slate-400">
                                            {{ $bed->currentAdmission->admission_date->format('M d, H:i') }}
                                        </p>

                                        <!-- Clinical Actions: Chart & Discharge -->
                                        <div class="pt-2 flex flex-col gap-1 border-t border-rose-200/60 dark:border-rose-900/40">
                                            <a href="{{ route('wards.chart', $bed->currentAdmission->id) }}"
                                               class="w-full text-center text-[10px] font-bold py-1 px-2 rounded-lg bg-blue-600 hover:bg-blue-500 text-white transition shadow-sm">
                                                📋 Open Chart
                                            </a>
                                            <button type="button" @click="transferModal = true; transferAdmissionId = {{ $bed->currentAdmission->id }}; transferPatientName = {{ \Illuminate\Support\Js::from($bed->currentAdmission->patient->name ?? 'Patient') }}" class="w-full text-center text-[10px] font-bold py-1 px-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-100 border border-slate-700 transition">Transfer Bed</button>
											<form method="POST" action="{{ route('wards.discharge', $bed->currentAdmission->id) }}">
                                                @csrf
                                                <button type="submit" class="w-full text-[10px] font-bold py-1 px-2 rounded-lg bg-rose-600 hover:bg-rose-500 text-white transition">
                                                    Discharge
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @else
                                    <div class="mt-3">
                                        <button type="button"
                                            @click="selectedBed = {{ $bed->id }}; selectedBedNumber = '{{ $bed->bed_number }}'; admitModal = true"
                                            class="w-full text-[10px] font-bold py-1 px-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white transition">
                                            + Assign Bed
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Admission Modal -->
        <div x-cloak x-show="admitModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div @click.away="admitModal = false" class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                        Assign Patient to Bed: <span class="text-blue-500" x-text="selectedBedNumber"></span>
                    </h3>
                    <button @click="admitModal = false" class="text-slate-400 hover:text-white text-lg">&times;</button>
                </div>

                <form method="POST" action="{{ route('wards.admit') }}" class="space-y-3.5">
                    @csrf
                    <input type="hidden" name="bed_id" :value="selectedBed">

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">Select Patient</label>
                        <select name="patient_id" required class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">-- Choose registered patient --</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}">{{ $patient->name }} ({{ $patient->patient_number }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">Reason / Diagnosis</label>
                        <textarea name="admission_reason" rows="2" placeholder="e.g. Post-op observation, acute malaria..." class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>

                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" @click="admitModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-500 text-white shadow-md shadow-blue-500/20">
                            Confirm Admission
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
@include("wards.transfer_modal")
</x-app-layout>

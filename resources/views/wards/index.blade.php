<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="hms-page-title">Ward Bed Board &amp; Inpatient Census</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Real-time bed availability, EWS clinical alerts, turnaround cleaning, and bedside charts
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('wards.handover') }}" class="hms-btn-secondary">
                    <x-icon name="arrow-left-right" class="w-4 h-4" />
                    SBAR Shift Handover
                </a>
                <button type="button" @click="$dispatch('open-new-ward-modal')" class="hms-btn-primary">
                    <x-icon name="plus" class="w-4 h-4" />
                    Open New Ward
                </button>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6"
         x-data="{
            search: '',
            statusFilter: 'all',
            wardFilter: 'all',
            admitModal: false,
            selectedBed: null,
            selectedBedNumber: '',
            selectedWardName: '',
            transferModal: false,
            transferAdmissionId: null,
            transferPatientName: '',
            dischargeModal: false,
            dischargeAdmissionId: null,
            dischargePatientName: '',
            dischargeBedNumber: '',
            newWardModal: false,
            matchesBed(status, bedNo, patientName, patientNo) {
                if (this.statusFilter !== 'all' && status !== this.statusFilter) return false;
                if (!this.search.trim()) return true;
                const q = this.search.toLowerCase();
                return bedNo.toLowerCase().includes(q)
                    || patientName.toLowerCase().includes(q)
                    || patientNo.toLowerCase().includes(q);
            }
         }"
         @open-new-ward-modal.window="newWardModal = true">

        @include('wards.census_strip')

        @if(session('success'))
            <div role="status" class="hms-alert-success">
                <x-icon name="check-circle" class="w-4 h-4 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error') || $errors->any())
            <div role="alert" class="hms-alert-error">
                <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" />
                <span>{{ session('error') ?? $errors->first() }}</span>
            </div>
        @endif

        <!-- Filter & Search Toolbar -->
        <div class="hms-card p-4 space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="relative flex-1 max-w-md">
                    <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <label for="ward-search" class="sr-only">Filter beds by patient name, patient number, or bed code</label>
                    <input id="ward-search" type="search" x-model="search" placeholder="Find patient, PT-No., or bed code (e.g. ICU-01)..." class="hms-input pl-10 py-2">
                </div>

                <div class="flex flex-wrap items-center gap-1.5 text-xs font-semibold" role="group" aria-label="Filter by bed status">
                    <button type="button" @click="statusFilter = 'all'"
                            :class="statusFilter === 'all' ? 'bg-[#1976D2] text-white border-[#1976D2]' : 'hms-btn-secondary'"
                            class="px-3 py-1.5 rounded-full border transition">All ({{ $totalBedsCount }})</button>
                    <button type="button" @click="statusFilter = 'occupied'"
                            :class="statusFilter === 'occupied' ? 'bg-[#1976D2] text-white border-[#1976D2]' : 'hms-badge-blue'"
                            class="px-3 py-1.5 rounded-full transition">Occupied ({{ $occupiedBedsCount }})</button>
                    <button type="button" @click="statusFilter = 'available'"
                            :class="statusFilter === 'available' ? 'bg-[#009688] text-white border-[#009688]' : 'hms-badge-teal'"
                            class="px-3 py-1.5 rounded-full transition">Clean &amp; Ready ({{ $availableBedsCount }})</button>
                    <button type="button" @click="statusFilter = 'cleaning'"
                            :class="statusFilter === 'cleaning' ? 'bg-[#ED9C24] text-white border-[#ED9C24]' : 'hms-badge-warning'"
                            class="px-3 py-1.5 rounded-full transition">Cleaning ({{ $cleaningBedsCount }})</button>
                    <button type="button" @click="statusFilter = 'maintenance'"
                            :class="statusFilter === 'maintenance' ? 'bg-slate-700 text-white border-slate-700' : 'hms-badge-neutral'"
                            class="px-3 py-1.5 rounded-full transition">Maintenance ({{ $maintenanceBedsCount }})</button>
                </div>
            </div>

            @if($wards->count() > 1)
                <div class="flex flex-wrap items-center gap-1.5 pt-2.5 border-t border-slate-100 dark:border-[#1C2A42] text-xs font-semibold">
                    <span class="text-slate-500 mr-1">Ward:</span>
                    <button type="button" @click="wardFilter = 'all'"
                            :class="wardFilter === 'all' ? 'bg-[#E3F2FD] dark:bg-blue-950/60 text-[#1565C0] dark:text-blue-300' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-[#17233B]'"
                            class="px-3 py-1 rounded-lg transition">All Wards</button>
                    @foreach($wards as $w)
                        <button type="button" @click="wardFilter = '{{ $w->id }}'"
                                :class="wardFilter === '{{ $w->id }}' ? 'bg-[#E3F2FD] dark:bg-blue-950/60 text-[#1565C0] dark:text-blue-300' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-[#17233B]'"
                                class="px-3 py-1 rounded-lg transition">{{ $w->name }}</button>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Wards & Bed Cards -->
        <div class="space-y-6">
            @forelse($wards as $ward)
                @php
                    $totalBeds = $ward->beds->count();
                    $occupiedCount = $ward->beds->where('status', 'occupied')->count();
                    $cleanReadyCount = $ward->beds->where('status', 'available')->count();
                    $cleaningCount = $ward->beds->where('status', 'cleaning')->count();
                    $pct = $totalBeds > 0 ? round(($occupiedCount / $totalBeds) * 100) : 0;
                @endphp
                <section x-show="wardFilter === 'all' || wardFilter === '{{ $ward->id }}'" class="hms-card p-5 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3.5 border-b border-slate-100 dark:border-[#1C2A42]">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ $ward->name }}</h2>
                                <span class="hms-badge-blue uppercase text-[10px]">{{ $ward->type }}</span>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums">
                                Rate: <strong class="text-slate-700 dark:text-slate-300">KES {{ number_format($ward->daily_rate, 2) }}/day</strong>
                                &bull; {{ $cleanReadyCount }} clean &amp; ready
                                @if($cleaningCount > 0)
                                    &bull; <span class="text-[#B26A00] dark:text-amber-400 font-semibold">{{ $cleaningCount }} in cleaning</span>
                                @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-3 text-xs font-semibold shrink-0">
                            <div class="w-28 hidden sm:block h-2 rounded-full bg-slate-100 dark:bg-[#17233B] overflow-hidden" aria-hidden="true">
                                <div class="h-full rounded-full {{ $pct >= 85 ? 'bg-[#D32F2F]' : 'bg-[#1976D2]' }}" style="width: {{ $pct }}%"></div>
                            </div>
                            <span class="tabular-nums text-slate-700 dark:text-slate-200">{{ $occupiedCount }}/{{ $totalBeds }} ({{ $pct }}%)</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5">
                        @foreach($ward->beds as $bed)
                            @php
                                $adm = $bed->currentAdmission;
                                $patient = $adm?->patient;
                                $vital = $adm?->latestVital;
                                $ews = $vital?->earlyWarning();
                                $pendingLabs = $adm?->labRequests->count() ?? 0;
                                $activeMeds = $adm?->medications->count() ?? 0;

                                $accentClass = match($bed->status) {
                                    'occupied' => ($ews && in_array($ews['level'], ['high', 'medium'], true))
                                        ? 'border-l-4 border-l-[#D32F2F] dark:border-l-red-500'
                                        : 'border-l-4 border-l-[#1976D2] dark:border-l-[#4AA0EE]',
                                    'cleaning' => 'border-l-4 border-l-[#ED9C24]',
                                    'maintenance' => 'border-l-4 border-l-slate-400',
                                    default => 'border-l-4 border-l-[#009688]',
                                };
                            @endphp

                            <article x-show="matchesBed(@js($bed->status), @js($bed->bed_number), @js($patient?->name ?? ''), @js($patient?->patient_number ?? ''))"
                                     class="hms-subcard p-4 flex flex-col justify-between gap-3 transition hover:shadow-card-hover {{ $accentClass }}">
                                <div class="space-y-2">
                                    <div class="flex items-start justify-between gap-2">
                                        <span class="text-sm font-bold font-mono text-slate-900 dark:text-white">{{ $bed->bed_number }}</span>

                                        @if($bed->status === 'occupied')
                                            @if($ews)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $ews['badge'] }}" title="{{ $ews['label'] }}">EWS {{ $ews['score'] }}</span>
                                            @else
                                                <span class="hms-badge-neutral text-[10px]">Needs Obs</span>
                                            @endif
                                        @elseif($bed->status === 'cleaning')
                                            <span class="hms-badge-warning uppercase text-[10px]">Cleaning</span>
                                        @elseif($bed->status === 'maintenance')
                                            <span class="hms-badge-neutral uppercase text-[10px]">Hold</span>
                                        @else
                                            <span class="hms-badge-teal uppercase text-[10px]">Ready</span>
                                        @endif
                                    </div>

                                    @if($bed->status === 'occupied' && $adm)
                                        <div class="space-y-1.5">
                                            <div>
                                                <h3 class="text-sm font-bold text-slate-900 dark:text-white leading-snug">{{ $patient?->name ?? 'Patient' }}</h3>
                                                <p class="text-[11px] text-slate-500 font-mono">
                                                    {{ $patient?->patient_number ?? 'N/A' }} &bull; {{ $adm->lengthOfStayLabel() }}
                                                    @if($patient?->dob) &bull; {{ \Carbon\Carbon::parse($patient->dob)->age }}y @endif
                                                </p>
                                            </div>

                                            @if($patient?->allergies)
                                                <span class="hms-badge-danger text-[10px]">
                                                    <x-icon name="alert-triangle" class="w-3 h-3" />
                                                    {{ \Illuminate\Support\Str::limit($patient->allergies, 24) }}
                                                </span>
                                            @endif

                                            <p class="text-xs text-slate-600 dark:text-slate-300 line-clamp-1"><strong>Dx:</strong> {{ $adm->admission_reason ?: 'Under observation' }}</p>
                                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                                <span class="text-[#009688] dark:text-[#26C6DA] font-semibold">{{ $activeMeds }} active Rx</span>
                                                @if($pendingLabs > 0)
                                                    &bull; <span class="text-[#1976D2] dark:text-[#64B5F6] font-semibold">{{ $pendingLabs }} pending lab{{ $pendingLabs === 1 ? '' : 's' }}</span>
                                                @endif
                                            </p>
                                        </div>
                                    @elseif($bed->status === 'cleaning')
                                        <p class="text-xs text-[#8D5300] dark:text-amber-300">{{ $bed->notes ?: 'Terminal cleaning required before next admission.' }}</p>
                                    @elseif($bed->status === 'maintenance')
                                        <p class="text-xs text-slate-600 dark:text-slate-400">{{ $bed->notes ?: 'Out of service for maintenance.' }}</p>
                                    @else
                                        <p class="text-xs text-slate-600 dark:text-slate-400">Sanitized and ready for admission or transfer.</p>
                                    @endif
                                </div>

                                @if($bed->status === 'occupied' && $adm)
                                    <div class="pt-2.5 border-t border-slate-200/80 dark:border-[#24324B] space-y-1.5">
                                        <a href="{{ route('wards.chart', $adm->id) }}" class="hms-btn-primary w-full py-1.5">Open Bedside Chart</a>
                                        <div class="grid grid-cols-2 gap-1.5">
                                            <button type="button" @click="transferModal = true; transferAdmissionId = {{ $adm->id }}; transferPatientName = {{ \Illuminate\Support\Js::from($patient?->name ?? 'Patient') }}" class="hms-btn-secondary py-1 px-2 text-[11px]">Transfer</button>
                                            <button type="button" @click="dischargeModal = true; dischargeAdmissionId = {{ $adm->id }}; dischargePatientName = {{ \Illuminate\Support\Js::from($patient?->name ?? 'Patient') }}; dischargeBedNumber = {{ \Illuminate\Support\Js::from($bed->bed_number) }}" class="hms-btn-danger-soft py-1 px-2 text-[11px]">Discharge</button>
                                        </div>
                                    </div>
                                @elseif($bed->status === 'cleaning')
                                    <div class="pt-2.5 border-t border-slate-200/80 dark:border-[#24324B] flex gap-1.5">
                                        <form method="POST" action="{{ route('wards.beds.status', $bed->id) }}" class="flex-1">
                                            @csrf
                                            <input type="hidden" name="status" value="available">
                                            <button type="submit" class="hms-btn-teal w-full py-1.5">Mark Ready</button>
                                        </form>
                                        <form method="POST" action="{{ route('wards.beds.status', $bed->id) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="maintenance">
                                            <button type="submit" class="hms-btn-secondary py-1.5 px-2.5">Hold</button>
                                        </form>
                                    </div>
                                @elseif($bed->status === 'maintenance')
                                    <div class="pt-2.5 border-t border-slate-200/80 dark:border-[#24324B]">
                                        <form method="POST" action="{{ route('wards.beds.status', $bed->id) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="cleaning">
                                            <button type="submit" class="hms-btn-secondary w-full py-1.5">Send for Cleaning</button>
                                        </form>
                                    </div>
                                @else
                                    <div class="pt-2.5 border-t border-slate-200/80 dark:border-[#24324B] flex gap-1.5">
                                        <button type="button" @click="selectedBed = {{ $bed->id }}; selectedBedNumber = {{ \Illuminate\Support\Js::from($bed->bed_number) }}; selectedWardName = {{ \Illuminate\Support\Js::from($ward->name) }}; admitModal = true" class="hms-btn-teal flex-1 py-1.5">
                                            <x-icon name="plus" class="w-3.5 h-3.5" /> Admit
                                        </button>
                                        <form method="POST" action="{{ route('wards.beds.status', $bed->id) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="cleaning">
                                            <button type="submit" class="hms-btn-secondary py-1.5 px-2.5">Clean</button>
                                        </form>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>
            @empty
                <div class="hms-card p-12 text-center space-y-3">
                    <x-icon name="bed-double" class="w-8 h-8 text-slate-400 mx-auto" />
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">No inpatient wards configured yet</h2>
                    <button type="button" @click="newWardModal = true" class="hms-btn-primary">Open New Ward</button>
                </div>
            @endforelse
        </div>

        <!-- ADMIT MODAL -->
        <div x-cloak x-show="admitModal" role="dialog" aria-modal="true" aria-labelledby="admit-modal-title"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm">
            <div @click.away="admitModal = false" @keydown.escape.window="admitModal = false" class="w-full max-w-md hms-card p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-[#24324B]">
                    <div>
                        <h3 id="admit-modal-title" class="text-base font-bold text-slate-900 dark:text-white">Admit Patient</h3>
                        <p class="text-xs text-slate-500 mt-0.5"><span x-text="selectedWardName"></span> &mdash; Bed <strong class="text-[#009688] font-mono" x-text="selectedBedNumber"></strong></p>
                    </div>
                    <button type="button" @click="admitModal = false" aria-label="Close admit dialog" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-[#17233B]"><x-icon name="x" class="w-4 h-4" /></button>
                </div>
                <form method="POST" action="{{ route('wards.admit') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="bed_id" :value="selectedBed">
                    <div>
                        <label for="admit-patient" class="hms-label">Select Patient *</label>
                        <select id="admit-patient" name="patient_id" required class="hms-select">
                            <option value="">-- Choose registered patient --</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}">{{ $patient->name }} ({{ $patient->patient_number }}){{ $patient->allergies ? ' — Allergy: ' . $patient->allergies : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="admit-type" class="hms-label">Admission Type</label>
                        <select id="admit-type" name="admission_type" class="hms-select">
                            <option value="emergency">Emergency / Casualty</option>
                            <option value="elective">Elective / Planned</option>
                            <option value="transfer">Referral / Transfer</option>
                        </select>
                    </div>
                    <div>
                        <label for="admit-reason" class="hms-label">Admitting Diagnosis</label>
                        <textarea id="admit-reason" name="admission_reason" rows="2" placeholder="e.g. Severe malaria for IV artesunate..." class="hms-input"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="admitModal = false" class="hms-btn-secondary">Cancel</button>
                        <button type="submit" class="hms-btn-teal">Confirm Admission</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- DISCHARGE MODAL -->
        <div x-cloak x-show="dischargeModal" role="dialog" aria-modal="true" aria-labelledby="discharge-modal-title"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm">
            <div @click.away="dischargeModal = false" @keydown.escape.window="dischargeModal = false" class="w-full max-w-md hms-card p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-[#24324B]">
                    <div>
                        <h3 id="discharge-modal-title" class="text-base font-bold text-slate-900 dark:text-white">Discharge Patient</h3>
                        <p class="text-xs text-slate-500 mt-0.5"><strong x-text="dischargePatientName"></strong> from Bed <span class="font-mono font-bold" x-text="dischargeBedNumber"></span></p>
                    </div>
                    <button type="button" @click="dischargeModal = false" aria-label="Close discharge dialog" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-[#17233B]"><x-icon name="x" class="w-4 h-4" /></button>
                </div>
                <form method="POST" :action="'/wards/discharge/' + dischargeAdmissionId" class="space-y-4">
                    @csrf
                    <div>
                        <label for="discharge-notes" class="hms-label">Discharge Summary &amp; Home Instructions</label>
                        <textarea id="discharge-notes" name="discharge_notes" rows="3" placeholder="e.g. Stable afebrile x48h, OPD review in 7 days..." class="hms-input"></textarea>
                    </div>
                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-[#FFF8E1] dark:bg-amber-950/30 border border-[#FFE082] dark:border-amber-800/70 cursor-pointer text-xs">
                        <input type="checkbox" name="send_to_cleaning" value="1" checked class="mt-0.5 rounded border-amber-400 text-amber-600">
                        <span class="text-[#8D5300] dark:text-amber-200"><strong>Send bed to Housekeeping for terminal cleaning</strong></span>
                    </label>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="dischargeModal = false" class="hms-btn-secondary">Cancel</button>
                        <button type="submit" class="hms-btn-danger">Complete Discharge</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- NEW WARD MODAL -->
        <div x-cloak x-show="newWardModal" role="dialog" aria-modal="true" aria-labelledby="new-ward-title"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm">
            <div @click.away="newWardModal = false" @keydown.escape.window="newWardModal = false" class="w-full max-w-md hms-card p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-[#24324B]">
                    <h3 id="new-ward-title" class="text-base font-bold text-slate-900 dark:text-white">Open New Inpatient Ward</h3>
                    <button type="button" @click="newWardModal = false" aria-label="Close new ward dialog" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-[#17233B]"><x-icon name="x" class="w-4 h-4" /></button>
                </div>
                <form method="POST" action="{{ route('wards.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="ward-name" class="hms-label">Ward Name *</label>
                        <input id="ward-name" type="text" name="name" required placeholder="e.g. Surgical Recovery Wing" class="hms-input">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="ward-type" class="hms-label">Unit Type *</label>
                            <select id="ward-type" name="type" required class="hms-select">
                                <option value="General">General</option>
                                <option value="Surgical">Surgical</option>
                                <option value="Medical">Medical</option>
                                <option value="ICU">ICU / HDU</option>
                                <option value="Maternity">Maternity</option>
                                <option value="Pediatric">Pediatric</option>
                                <option value="Isolation">Isolation</option>
                            </select>
                        </div>
                        <div>
                            <label for="ward-capacity" class="hms-label">Beds *</label>
                            <input id="ward-capacity" type="number" name="capacity" required min="1" max="60" value="6" class="hms-input">
                        </div>
                    </div>
                    <div>
                        <label for="ward-rate" class="hms-label">Daily Bed Charge (KES) *</label>
                        <input id="ward-rate" type="number" step="50" min="0" name="daily_rate" required value="2000" class="hms-input">
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="newWardModal = false" class="hms-btn-secondary">Cancel</button>
                        <button type="submit" class="hms-btn-primary">Create Ward</button>
                    </div>
                </form>
            </div>
        </div>

        @include('wards.transfer_modal')
    </div>
</x-app-layout>

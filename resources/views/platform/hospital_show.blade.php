<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <a href="{{ route('platform.hospitals.index') }}" class="text-xs font-bold text-[#1976D2] hover:underline">&larr; All Hospitals</a>
                <h1 class="hms-page-title mt-1">{{ $hospital->name }}</h1>
                <p class="text-sm text-slate-500 font-mono">{{ $hospital->code }} · {{ $hospital->suite?->name ?? 'No Suite' }}</p>
            </div>
            <form action="{{ route('platform.hospitals.toggle', $hospital->id) }}" method="POST">
                @csrf
                <button type="submit" class="{{ $hospital->is_active ? 'hms-btn-secondary text-[#D32F2F]' : 'hms-btn-teal' }} text-xs">
                    {{ $hospital->is_active ? 'Suspend Hospital' : 'Activate Hospital' }}
                </button>
            </form>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('message'))
            <div role="status" class="hms-alert-success"><x-icon name="check-circle" class="w-4 h-4 shrink-0" /><span>{{ session('message') }}</span></div>
        @endif
        @if($errors->any())
            <div role="alert" class="hms-alert-danger">
                <div>
                    @foreach($errors->all() as $err)
                        <p>{{ $err }}</p>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="hms-card p-4">
                <span class="text-[11px] font-bold uppercase text-slate-500">Staff</span>
                <p class="text-2xl font-bold tabular-nums mt-1">{{ $usage['staff'] }}</p>
            </div>
            <div class="hms-card p-4">
                <span class="text-[11px] font-bold uppercase text-slate-500">Departments</span>
                <p class="text-2xl font-bold tabular-nums mt-1">{{ $usage['departments'] }}</p>
            </div>
            <div class="hms-card p-4">
                <span class="text-[11px] font-bold uppercase text-slate-500">Patients (Count)</span>
                <p class="text-2xl font-bold tabular-nums mt-1">{{ $usage['patients'] }}</p>
            </div>
            <div class="hms-card p-4">
                <span class="text-[11px] font-bold uppercase text-slate-500">Encounters (Count)</span>
                <p class="text-2xl font-bold tabular-nums mt-1">{{ $usage['encounters'] }}</p>
            </div>
        </div>

        <section class="hms-card p-6">
            <h2 class="hms-section-title text-base mb-4">Profile & Assigned Suite</h2>
            <form action="{{ route('platform.hospitals.update', $hospital->id) }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @csrf @method('PUT')
                <div>
                    <label class="hms-label">Hospital Name</label>
                    <input type="text" name="name" value="{{ $hospital->name }}" required class="hms-input text-sm">
                </div>
                <div>
                    <label class="hms-label">Facility Type</label>
                    <select name="facility_type" class="hms-input text-sm">
                        <option value="clinic" @selected($hospital->facility_type === 'clinic')>Small Clinic</option>
                        <option value="medium_hospital" @selected($hospital->facility_type === 'medium_hospital')>Medium Hospital</option>
                        <option value="referral_hospital" @selected($hospital->facility_type === 'referral_hospital')>Large / Referral Hospital</option>
                    </select>
                </div>
                <div>
                    <label class="hms-label">Assigned Suite</label>
                    <select name="suite_id" class="hms-input text-sm">
                        @foreach($suites as $suite)
                            <option value="{{ $suite->id }}" @selected($hospital->suite_id === $suite->id)>{{ $suite->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="hms-label">Billing Policy</label>
                    <select name="billing_policy" class="hms-input text-sm">
                        <option value="post_on_confirm" @selected($hospital->billing_policy === 'post_on_confirm')>Post on Confirm</option>
                        <option value="prepay" @selected($hospital->billing_policy === 'prepay')>Prepay</option>
                        <option value="allow_credit" @selected($hospital->billing_policy === 'allow_credit')>Allow Credit</option>
                    </select>
                </div>
                <div>
                    <label class="hms-label">Email</label>
                    <input type="email" name="email" value="{{ $hospital->email }}" class="hms-input text-sm">
                </div>
                <div>
                    <label class="hms-label">Phone</label>
                    <input type="text" name="phone" value="{{ $hospital->phone }}" class="hms-input text-sm">
                </div>
                <div class="md:col-span-3 flex justify-end">
                    <button type="submit" class="hms-btn-primary text-xs">Save Profile & Suite</button>
                </div>
            </form>
        </section>

        <section class="hms-card p-6">
            <h2 class="hms-section-title text-base">Custom Module Entitlements (Overrides)</h2>
            <p class="text-xs text-slate-500 mb-4">Tailor exactly which modules this hospital can access. Dependencies are strictly validated on save.</p>

            <form action="{{ route('platform.hospitals.modules', $hospital->id) }}" method="POST" class="space-y-6">
                @csrf @method('PUT')
                @foreach($groupedModules as $category => $mods)
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">{{ $category }}</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                            @foreach($mods as $mod)
                                @php $checked = in_array($mod['key'], $enabledModules, true); @endphp
                                <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 dark:border-[#24324B] hover:bg-slate-50 dark:hover:bg-[#17233B] cursor-pointer">
                                    <input type="checkbox" name="modules[]" value="{{ $mod['key'] }}" @checked($checked) class="mt-0.5 rounded border-slate-300 text-[#1976D2]">
                                    <span class="min-w-0">
                                        <span class="block text-xs font-bold text-slate-900 dark:text-white">
                                            {{ $mod['name'] }}
                                            @if(isset($overrides[$mod['key']]))
                                                <span class="ml-1 text-[10px] text-amber-600">(Override)</span>
                                            @endif
                                        </span>
                                        <span class="block text-[11px] text-slate-500">{{ $mod['description'] }}</span>
                                        @if(!empty($mod['dependencies']))
                                            <span class="block text-[10px] text-[#009688] mt-0.5">Requires: {{ implode(', ', $mod['dependencies']) }}</span>
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div class="flex justify-end">
                    <button type="submit" class="hms-btn-teal text-xs">Save Custom Entitlements</button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>

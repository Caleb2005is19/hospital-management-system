<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="hms-page-title">Hospital Tenants</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Register healthcare facilities, assign suites, and provision Hospital Managers</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6" x-data="{ openCreate: false }">
        @if(session('message'))
            <div role="status" class="hms-alert-success"><x-icon name="check-circle" class="w-4 h-4 shrink-0" /><span>{{ session('message') }}</span></div>
        @endif
        @if($errors->any())
            <div role="alert" class="hms-alert-danger"><x-icon name="alert-triangle" class="w-4 h-4 shrink-0" /><span>{{ $errors->first() }}</span></div>
        @endif

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <form method="GET" action="{{ route('platform.hospitals.index') }}" class="flex gap-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="Search facility name or code..." class="hms-input py-1.5 text-xs w-64">
                <button type="submit" class="hms-btn-secondary py-1.5 px-3 text-xs">Search</button>
            </form>
            <button type="button" @click="openCreate = !openCreate" class="hms-btn-primary text-xs">
                <x-icon name="plus" class="w-4 h-4" /> Register New Hospital
            </button>
        </div>

        <form x-show="openCreate" x-cloak action="{{ route('platform.hospitals.store') }}" method="POST" class="hms-card p-6 space-y-4">
            @csrf
            <h2 class="hms-section-title text-base">Onboard Healthcare Facility</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="hms-label">Hospital Name *</label>
                    <input type="text" name="name" required class="hms-input text-sm" placeholder="e.g. Rift Valley Clinic">
                </div>
                <div>
                    <label class="hms-label">Facility Code *</label>
                    <input type="text" name="code" required class="hms-input text-sm uppercase font-mono" placeholder="e.g. RVC-01">
                </div>
                <div>
                    <label class="hms-label">Facility Type *</label>
                    <select name="facility_type" class="hms-input text-sm">
                        <option value="clinic">Small Clinic</option>
                        <option value="medium_hospital">Medium Hospital</option>
                        <option value="referral_hospital">Large / Referral Hospital</option>
                    </select>
                </div>
                <div>
                    <label class="hms-label">Assigned Suite *</label>
                    <select name="suite_id" class="hms-input text-sm">
                        @foreach($suites as $suite)
                            <option value="{{ $suite->id }}">{{ $suite->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="hms-label">Billing Policy *</label>
                    <select name="billing_policy" class="hms-input text-sm">
                        <option value="post_on_confirm">Post Charge on Confirmation</option>
                        <option value="prepay">Require Prepayment</option>
                        <option value="allow_credit">Allow Emergency Credit</option>
                    </select>
                </div>
                <div>
                    <label class="hms-label">Facility Phone</label>
                    <input type="text" name="phone" class="hms-input text-sm" placeholder="+254...">
                </div>
                <div>
                    <label class="hms-label">Facility Email</label>
                    <input type="email" name="email" class="hms-input text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="hms-label">Address</label>
                    <input type="text" name="address" class="hms-input text-sm">
                </div>
            </div>

            <div class="border-t border-slate-200 dark:border-[#24324B] pt-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Initial Hospital Manager Account (Optional)</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <input type="text" name="manager_name" placeholder="Manager Full Name" class="hms-input text-sm">
                    <input type="email" name="manager_email" placeholder="manager@facility.org" class="hms-input text-sm">
                    <input type="password" name="manager_password" placeholder="Temporary Password (min 8)" class="hms-input text-sm">
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" @click="openCreate = false" class="hms-btn-secondary text-xs">Cancel</button>
                <button type="submit" class="hms-btn-primary text-xs">Create Hospital Tenant</button>
            </div>
        </form>

        <section class="hms-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="hms-th">Hospital</th>
                            <th class="hms-th">Type</th>
                            <th class="hms-th">Suite</th>
                            <th class="hms-th text-right">Users</th>
                            <th class="hms-th text-right">Patients</th>
                            <th class="hms-th text-right">Status</th>
                            <th class="hms-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @foreach($hospitals as $h)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70 transition">
                                <td class="hms-td">
                                    <span class="font-bold text-slate-900 dark:text-white block">{{ $h->name }}</span>
                                    <span class="text-xs font-mono text-slate-500">{{ $h->code }}</span>
                                </td>
                                <td class="hms-td text-xs">{{ str_replace('_', ' ', ucfirst($h->facility_type)) }}</td>
                                <td class="hms-td"><span class="hms-badge-blue">{{ $h->suite?->name ?? 'None' }}</span></td>
                                <td class="hms-td text-right tabular-nums">{{ $h->users_count }}</td>
                                <td class="hms-td text-right tabular-nums">{{ $h->patients_count }}</td>
                                <td class="hms-td text-right">
                                    <span class="{{ $h->is_active ? 'hms-badge-success' : 'hms-badge-danger' }}">{{ $h->is_active ? 'Active' : 'Suspended' }}</span>
                                </td>
                                <td class="hms-td text-right whitespace-nowrap">
                                    <a href="{{ route('platform.hospitals.show', $h->id) }}" class="hms-btn-secondary py-1 px-3 text-xs">Configure</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="hms-page-title">Departments & Facility Settings</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Manage {{ $hospital?->name ?? 'your hospital' }}'s departments and operational billing policy</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('message'))
            <div role="status" class="hms-alert-success"><x-icon name="check-circle" class="w-4 h-4 shrink-0" /><span>{{ session('message') }}</span></div>
        @endif
        @if($errors->any())
            <div role="alert" class="hms-alert-danger"><x-icon name="alert-triangle" class="w-4 h-4 shrink-0" /><span>{{ $errors->first() }}</span></div>
        @endif

        <section class="hms-card p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="hms-section-title text-base">Assigned Suite & Operational Profile</h2>
                    <p class="text-xs text-slate-500">Suite assignments are controlled by the Platform System Administrator.</p>
                </div>
                <span class="hms-badge-blue">{{ $hospital?->suite?->name ?? 'Standard' }}</span>
            </div>

            @if($hospital)
                <form action="{{ route('admin.settings.update') }}" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    @csrf @method('PUT')
                    <div>
                        <label class="hms-label">Billing Policy</label>
                        <select name="billing_policy" class="hms-input text-sm">
                            <option value="post_on_confirm" @selected($hospital->billing_policy === 'post_on_confirm')>Post Charge on Confirm</option>
                            <option value="prepay" @selected($hospital->billing_policy === 'prepay')>Prepay Required</option>
                            <option value="allow_credit" @selected($hospital->billing_policy === 'allow_credit')>Allow Emergency Credit</option>
                        </select>
                    </div>
                    <div>
                        <label class="hms-label">Contact Email</label>
                        <input type="email" name="email" value="{{ $hospital->email }}" class="hms-input text-sm">
                    </div>
                    <div>
                        <label class="hms-label">Contact Phone</label>
                        <input type="text" name="phone" value="{{ $hospital->phone }}" class="hms-input text-sm">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="hms-btn-primary text-xs w-full">Save Settings</button>
                    </div>
                    <div class="md:col-span-4">
                        <label class="hms-label">Facility Address</label>
                        <input type="text" name="address" value="{{ $hospital->address }}" class="hms-input text-sm">
                    </div>
                </form>

                <div class="mt-4 pt-4 border-t border-slate-200 dark:border-[#24324B]">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block mb-2">Enabled Modules for This Facility</span>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($moduleLabels as $label)
                            <span class="hms-badge-success">{{ $label }}</span>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        <section class="hms-card p-6 space-y-4">
            <h2 class="hms-section-title text-base">Hospital Departments</h2>
            <form action="{{ route('admin.departments.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-3 bg-slate-50 dark:bg-[#111B2E] p-4 rounded-xl border border-slate-200 dark:border-[#24324B]">
                @csrf
                <input type="text" name="code" placeholder="Code (e.g. RAD)" required class="hms-input text-xs uppercase font-mono">
                <input type="text" name="name" placeholder="Department Name" required class="hms-input text-xs">
                <select name="head_user_id" class="hms-input text-xs">
                    <option value="">— Assign Head (optional) —</option>
                    @foreach($staff as $member)
                        <option value="{{ $member->id }}">{{ $member->name }} ({{ $member->roleLabel() }})</option>
                    @endforeach
                </select>
                <button type="submit" class="hms-btn-teal text-xs">Add Department</button>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="hms-th">Code</th>
                            <th class="hms-th">Department</th>
                            <th class="hms-th">Head of Department</th>
                            <th class="hms-th text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($departments as $dept)
                            <tr>
                                <td class="hms-td font-mono text-xs font-bold text-[#1976D2]">{{ $dept->code }}</td>
                                <td class="hms-td font-semibold text-slate-900 dark:text-white">{{ $dept->name }}</td>
                                <td class="hms-td text-xs text-slate-600 dark:text-slate-300">{{ $dept->head?->name ?? 'Unassigned' }}</td>
                                <td class="hms-td text-right">
                                    <span class="{{ $dept->is_active ? 'hms-badge-success' : 'hms-badge-danger' }}">{{ $dept->is_active ? 'Active' : 'Inactive' }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-8 text-center text-sm text-slate-400">No departments configured yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>

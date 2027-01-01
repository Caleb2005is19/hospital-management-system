<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="hms-page-title">Platform Control Center</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Multi-hospital SaaS governance, facility suites, module entitlements, and platform audit logs
                </p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('platform.hospitals.index') }}" class="hms-btn-primary text-xs">
                    <x-icon name="plus" class="w-4 h-4" /> Register Hospital
                </a>
                <a href="{{ route('platform.suites.index') }}" class="hms-btn-secondary text-xs">
                    Manage Suites
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
            <div class="hms-card p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Hospitals</span>
                <p class="text-2xl font-bold text-[#1976D2] dark:text-[#64B5F6] mt-1 tabular-nums">{{ $stats['total_hospitals'] }}</p>
            </div>
            <div class="hms-card p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Active Facilities</span>
                <p class="text-2xl font-bold text-[#2E7D32] dark:text-emerald-400 mt-1 tabular-nums">{{ $stats['active_hospitals'] }}</p>
            </div>
            <div class="hms-card p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Suites</span>
                <p class="text-2xl font-bold text-[#008B9E] dark:text-[#26C6DA] mt-1 tabular-nums">{{ $stats['total_suites'] }}</p>
            </div>
            <div class="hms-card p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Modules</span>
                <p class="text-2xl font-bold text-slate-900 dark:text-white mt-1 tabular-nums">{{ $stats['total_modules'] }}</p>
            </div>
            <div class="hms-card p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Staff Accounts</span>
                <p class="text-2xl font-bold text-slate-900 dark:text-white mt-1 tabular-nums">{{ $stats['total_users'] }}</p>
            </div>
            <div class="hms-card p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Patients (Agg.)</span>
                <p class="text-2xl font-bold text-slate-900 dark:text-white mt-1 tabular-nums">{{ $stats['aggregate_patients'] }}</p>
            </div>
        </div>

        <div class="hms-alert-info flex items-center gap-2 text-xs">
            <x-icon name="shield-check" class="w-4 h-4 shrink-0" />
            <span>Privacy Boundary Active: Platform System Administrators manage tenants, suites, and entitlements using aggregate metrics only. Direct access to hospital patient records is disabled.</span>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            <section class="hms-card overflow-hidden xl:col-span-2">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-[#24324B] flex items-center justify-between">
                    <h2 class="hms-section-title text-base">Registered Healthcare Facilities</h2>
                    <a href="{{ route('platform.hospitals.index') }}" class="text-xs font-bold text-[#1976D2] dark:text-[#64B5F6] hover:underline">View all &rarr;</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr>
                                <th class="hms-th">Hospital</th>
                                <th class="hms-th">Suite</th>
                                <th class="hms-th text-right">Staff</th>
                                <th class="hms-th text-right">Patients</th>
                                <th class="hms-th text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                            @foreach($hospitals as $h)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70 transition">
                                    <td class="hms-td">
                                        <a href="{{ route('platform.hospitals.show', $h->id) }}" class="font-bold text-slate-900 dark:text-white hover:text-[#1976D2]">{{ $h->name }}</a>
                                        <span class="block text-[11px] font-mono text-slate-500">{{ $h->code }} · {{ str_replace('_', ' ', ucfirst($h->facility_type)) }}</span>
                                    </td>
                                    <td class="hms-td">
                                        <span class="hms-badge-blue">{{ $h->suite?->name ?? 'Unassigned' }}</span>
                                        @if($h->moduleOverrides->isNotEmpty())
                                            <span class="block text-[10px] text-amber-600 mt-0.5">{{ $h->moduleOverrides->count() }} custom override(s)</span>
                                        @endif
                                    </td>
                                    <td class="hms-td text-right tabular-nums">{{ $h->users_count }}</td>
                                    <td class="hms-td text-right tabular-nums">{{ $h->patients_count }}</td>
                                    <td class="hms-td text-right">
                                        <span class="{{ $h->is_active ? 'hms-badge-success' : 'hms-badge-danger' }}">{{ $h->is_active ? 'Active' : 'Suspended' }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="hms-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-[#24324B] flex items-center justify-between">
                    <h2 class="hms-section-title text-base">Recent Platform Activity</h2>
                    <a href="{{ route('platform.audit.index') }}" class="text-xs font-bold text-[#1976D2] hover:underline">All logs</a>
                </div>
                <div class="divide-y divide-slate-100 dark:divide-[#1C2A42] max-h-96 overflow-y-auto">
                    @forelse($recentAudit as $log)
                        <div class="px-5 py-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[10px] font-bold text-[#1976D2] dark:text-[#64B5F6]">{{ $log->action }}</span>
                                <span class="text-[10px] text-slate-400">{{ $log->created_at?->diffForHumans() }}</span>
                            </div>
                            <p class="text-slate-700 dark:text-slate-300 mt-0.5">{{ $log->summary }}</p>
                        </div>
                    @empty
                        <p class="p-6 text-center text-xs text-slate-400">No audit events recorded yet.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>

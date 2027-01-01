<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="hms-page-title">Security &amp; Audit Center</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Monitor active workstations, revoke sessions immediately, and review immutable administrative audit logs
                </p>
            </div>
            <form method="POST" action="{{ route('admin.security.sessions.revoke-others') }}">
                @csrf
                <button type="submit" class="hms-btn-danger-soft">
                    <x-icon name="log-out" class="w-4 h-4" />
                    Sign Out All Other Devices
                </button>
            </form>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('message'))
            <div role="status" class="hms-alert-success"><x-icon name="check-circle" class="w-4 h-4 shrink-0" /><span>{{ session('message') }}</span></div>
        @endif
        @if(session('error'))
            <div role="alert" class="hms-alert-error"><x-icon name="alert-triangle" class="w-4 h-4 shrink-0" /><span>{{ session('error') }}</span></div>
        @endif

        <!-- Security Posture KPIs -->
        <div class="grid grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="hms-card p-4"><span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Active Admins</span><p class="text-2xl font-bold text-[#1976D2] dark:text-[#64B5F6] mt-1 tabular-nums">{{ $posture['active_admins'] }}</p></div>
            <div class="hms-card p-4"><span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Suspended Staff</span><p class="text-2xl font-bold text-[#B26A00] dark:text-amber-400 mt-1 tabular-nums">{{ $posture['inactive_staff'] }}</p></div>
            <div class="hms-card p-4"><span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Active Sessions</span><p class="text-2xl font-bold text-[#009688] dark:text-[#26C6DA] mt-1 tabular-nums">{{ $posture['active_sessions'] }}</p></div>
            <div class="hms-card p-4"><span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Open Shifts</span><p class="text-2xl font-bold mt-1 tabular-nums">{{ $posture['open_cashier_shifts'] }}</p></div>
            <div class="hms-card p-4"><span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Pending Approvals</span><p class="text-2xl font-bold {{ $posture['pending_approvals'] > 0 ? 'text-[#D32F2F] dark:text-red-400' : '' }} mt-1 tabular-nums">{{ $posture['pending_approvals'] }}</p></div>
            <div class="hms-card p-4"><span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Audit Events (24h)</span><p class="text-2xl font-bold mt-1 tabular-nums">{{ $posture['audit_events_24h'] }}</p></div>
        </div>

        <!-- Active Sessions Table -->
        <section class="hms-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-[#24324B]">
                <h2 class="hms-section-title text-base">Active Workstation Sessions</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Revoke suspicious or unattended terminals with a single click</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="hms-th">User</th>
                            <th class="hms-th">Role</th>
                            <th class="hms-th">IP Address</th>
                            <th class="hms-th">Last Activity</th>
                            <th class="hms-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($activeSessions as $s)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70">
                                <td class="hms-td">
                                    <span class="font-semibold text-slate-900 dark:text-white">{{ $s->name ?? 'Unknown' }}</span>
                                    @if($s->is_current)<span class="hms-badge-success ml-1 text-[10px]">This device</span>@endif
                                    <span class="block text-xs font-mono text-slate-500">{{ $s->email }}</span>
                                </td>
                                <td class="hms-td"><span class="hms-badge-blue uppercase text-[10px]">{{ str_replace('_', ' ', $s->usertype ?? 'user') }}</span></td>
                                <td class="hms-td font-mono text-xs">{{ $s->ip_address ?: '—' }}</td>
                                <td class="hms-td text-xs text-slate-500">{{ $s->last_seen->diffForHumans() }}</td>
                                <td class="hms-td text-right">
                                    @if(! $s->is_current)
                                        <form method="POST" action="{{ route('admin.security.sessions.revoke', $s->id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="hms-btn-danger-soft py-1 px-2.5">Revoke</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">Current</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-10 text-center text-sm text-slate-500">No active authenticated sessions recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Audit Log Table -->
        <section class="hms-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-[#24324B] flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <h2 class="hms-section-title text-base">Immutable Administrative Audit Log</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Tracks staff access changes, pricing edits, exports, and session revocations</p>
                </div>
                <a href="{{ route('admin.reports.export', 'audit-logs') }}" class="hms-btn-secondary py-1.5 px-3 self-start lg:self-auto">Export CSV</a>
            </div>

            <form method="GET" action="{{ route('admin.security.index') }}" class="p-4 border-b border-slate-200 dark:border-[#24324B] flex flex-col md:flex-row gap-2.5">
                <input type="search" name="search" value="{{ $search }}" placeholder="Search summary, target, or IP..." class="hms-input py-2 flex-1">
                <select name="action" class="hms-select py-2 md:w-52">
                    <option value="all" @selected($actionFilter === 'all')>All Actions</option>
                    @foreach($distinctActions as $act)
                        <option value="{{ $act }}" @selected($actionFilter === $act)>{{ $act }}</option>
                    @endforeach
                </select>
                <select name="severity" class="hms-select py-2 md:w-36">
                    <option value="all" @selected($severityFilter === 'all')>All Levels</option>
                    <option value="info" @selected($severityFilter === 'info')>Info</option>
                    <option value="warning" @selected($severityFilter === 'warning')>Warning</option>
                    <option value="critical" @selected($severityFilter === 'critical')>Critical</option>
                </select>
                <button type="submit" class="hms-btn-primary py-2">Filter</button>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="hms-th">Time</th>
                            <th class="hms-th">Actor</th>
                            <th class="hms-th">Action</th>
                            <th class="hms-th">Severity</th>
                            <th class="hms-th">Summary</th>
                            <th class="hms-th">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($auditLogs as $log)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70">
                                <td class="hms-td text-xs font-mono whitespace-nowrap">{{ $log->created_at?->format('d M Y, H:i') }}</td>
                                <td class="hms-td text-xs font-semibold">{{ $log->actor->name ?? 'System' }}</td>
                                <td class="hms-td font-mono text-xs text-[#1976D2] dark:text-[#64B5F6]">{{ $log->action }}</td>
                                <td class="hms-td">
                                    <span class="{{ $log->severity === 'critical' ? 'hms-badge-danger' : ($log->severity === 'warning' ? 'hms-badge-warning' : 'hms-badge-blue') }} uppercase text-[10px]">{{ $log->severity }}</span>
                                </td>
                                <td class="hms-td text-xs">{{ $log->summary }}</td>
                                <td class="hms-td font-mono text-xs text-slate-500">{{ $log->ip_address ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-10 text-center text-sm text-slate-500">No audit events recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($auditLogs->hasPages())
                <div class="px-5 py-3.5 border-t border-slate-200 dark:border-[#24324B]">{{ $auditLogs->links() }}</div>
            @endif
        </section>
    </div>
</x-app-layout>

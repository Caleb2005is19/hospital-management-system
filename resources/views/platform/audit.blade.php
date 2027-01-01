<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="hms-page-title">Platform Audit Logs</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Immutable trail of tenant onboarding, suite updates, and security events across the platform</p>
        </div>
    </x-slot>

    <div class="space-y-4">
        <form method="GET" action="{{ route('platform.audit.index') }}" class="flex gap-2">
            <input type="text" name="search" value="{{ $search }}" placeholder="Filter action, target, summary..." class="hms-input py-1.5 text-xs w-72">
            <button type="submit" class="hms-btn-secondary py-1.5 px-3 text-xs">Filter</button>
        </form>

        <section class="hms-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="hms-th">Timestamp</th>
                            <th class="hms-th">Actor</th>
                            <th class="hms-th">Action</th>
                            <th class="hms-th">Summary</th>
                            <th class="hms-th">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($logs as $log)
                            <tr>
                                <td class="hms-td text-xs font-mono whitespace-nowrap">{{ $log->created_at?->format('Y-m-d H:i') }}</td>
                                <td class="hms-td text-xs font-semibold">{{ $log->actor?->name ?? 'System' }}</td>
                                <td class="hms-td font-mono text-xs text-[#1976D2] dark:text-[#64B5F6]">{{ $log->action }}</td>
                                <td class="hms-td text-xs">{{ $log->summary }}</td>
                                <td class="hms-td text-xs font-mono text-slate-500">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-10 text-center text-sm text-slate-400">No audit logs found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-slate-200 dark:border-[#24324B]">{{ $logs->links() }}</div>
        </section>
    </div>
</x-app-layout>

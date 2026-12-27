<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div>
                <h1 class="hms-page-title">Patient Medical Records (EHR)</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Search by name, phone, national ID, or patient number to inspect complete longitudinal charts
                </p>
            </div>
            @if(Auth::user()->hasAnyRole(['admin', 'receptionist', 'nurse', 'doctor']))
                <a href="{{ route('patients.index') }}" class="hms-btn-secondary">
                    <x-icon name="arrow-left" class="w-4 h-4" />
                    Reception Desk
                </a>
            @endif
        </div>
    </x-slot>

    <div class="space-y-5">
        <div class="hms-card p-4">
            <form method="GET" action="{{ route('ehr.index') }}" class="flex flex-col sm:flex-row gap-2" role="search">
                <div class="relative flex-1">
                    <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <label for="ehr-search" class="sr-only">Search patient records</label>
                    <input id="ehr-search" type="search" name="search" value="{{ request('search') }}"
                           placeholder="Type patient name, phone number, national ID, or PT-XXXX..."
                           class="hms-input pl-10">
                </div>
                <div class="flex gap-2 shrink-0">
                    <button type="submit" class="hms-btn-primary px-5">Search</button>
                    @if(request('search'))
                        <a href="{{ route('ehr.index') }}" class="hms-btn-secondary">Clear</a>
                    @endif
                </div>
            </form>
        </div>

        <section class="hms-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th scope="col" class="hms-th">Patient</th>
                            <th scope="col" class="hms-th">Phone / ID</th>
                            <th scope="col" class="hms-th">Gender / Age</th>
                            <th scope="col" class="hms-th">Total Visits</th>
                            <th scope="col" class="hms-th text-right">Medical History</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($patients as $p)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70 transition">
                                <td class="hms-td">
                                    <span class="font-semibold text-slate-900 dark:text-white block">{{ $p->name }}</span>
                                    <span class="text-xs text-[#1976D2] dark:text-[#64B5F6] font-mono font-semibold">{{ $p->patient_number ?? 'PT-#' . $p->id }}</span>
                                </td>
                                <td class="hms-td text-xs">
                                    <div class="font-mono tabular-nums">{{ $p->phone ?? 'N/A' }}</div>
                                    <div class="text-slate-500">ID: {{ $p->national_id ?? 'N/A' }}</div>
                                </td>
                                <td class="hms-td text-xs">
                                    {{ ucfirst($p->gender ?? 'N/A') }}
                                    @if($p->dob)
                                        <span class="text-slate-500">/ {{ \Carbon\Carbon::parse($p->dob)->age }} yrs</span>
                                    @endif
                                </td>
                                <td class="hms-td">
                                    <span class="hms-badge-blue tabular-nums">{{ $p->encounters_count ?? $p->encounters->count() }} visits</span>
                                </td>
                                <td class="hms-td text-right">
                                    <a href="{{ route('patients.history', $p->id) }}" class="hms-btn-secondary py-1.5 px-3">
                                        <x-icon name="file-text" class="w-3.5 h-3.5" />
                                        View Chart
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-12 text-sm text-slate-500 dark:text-slate-400">
                                    No patient records found matching your search.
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
    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-slate-900 dark:text-white">
                    Patient Longitudinal Medical Records
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Search by name, phone, national ID, or patient number to inspect complete clinical charts
                </p>
            </div>
            @if(Auth::user()->hasAnyRole(['admin', 'receptionist', 'nurse', 'doctor']))
                <a href="{{ route('patients.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-bold transition">
                    &larr; Back to Reception
                </a>
            @endif
        </div>
    </x-slot>

    <div class="space-y-6">
        <!-- Search Bar -->
        <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-800">
            <form method="GET" action="{{ route('ehr.index') }}" class="flex flex-col sm:flex-row gap-2" role="search">
                <label for="ehr-search" class="sr-only">Search patient records</label>
                <input id="ehr-search" type="search" name="search" value="{{ request('search') }}"
                       placeholder="Type patient name, phone number, national ID, or PT-XXXX..."
                       class="w-full px-4 py-2.5 border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 rounded-xl text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <div class="flex gap-2 shrink-0">
                    <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-xl transition">
                        Search
                    </button>
                    @if(request('search'))
                        <a href="{{ route('ehr.index') }}" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-sm font-semibold rounded-xl inline-flex items-center">
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Patients EHR Table -->
        <div class="bg-white dark:bg-slate-900 shadow-sm border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-left text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                        <tr>
                            <th scope="col" class="px-6 py-3.5">Patient</th>
                            <th scope="col" class="px-6 py-3.5">Phone / ID</th>
                            <th scope="col" class="px-6 py-3.5">Gender / Age</th>
                            <th scope="col" class="px-6 py-3.5">Total Visits</th>
                            <th scope="col" class="px-6 py-3.5 text-right">Medical History</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($patients as $p)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $p->name }}</div>
                                    <div class="text-xs text-blue-600 dark:text-blue-400 font-mono font-semibold">{{ $p->patient_number ?? 'PT-#' . $p->id }}</div>
                                </td>
                                <td class="px-6 py-4 text-slate-700 dark:text-slate-300 text-xs">
                                    <div class="font-mono">{{ $p->phone ?? 'N/A' }}</div>
                                    <div class="text-slate-500">ID: {{ $p->national_id ?? 'N/A' }}</div>
                                </td>
                                <td class="px-6 py-4 text-slate-700 dark:text-slate-300 text-xs">
                                    {{ ucfirst($p->gender ?? 'N/A') }}
                                    @if($p->dob)
                                        <span class="text-slate-500">/ {{ \Carbon\Carbon::parse($p->dob)->age }} yrs</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-1 text-xs bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 rounded-full font-semibold">
                                        {{ $p->encounters_count ?? $p->encounters->count() }} visits
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('patients.history', $p->id) }}" class="inline-flex items-center gap-1 px-3.5 py-1.5 bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/50 dark:hover:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 rounded-xl text-xs font-bold transition">
                                        View Clinical Chart &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-10 text-slate-500 dark:text-slate-400">
                                    No patient records found matching your search.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>{{ $patients->links() }}</div>
    </div>
</x-app-layout>

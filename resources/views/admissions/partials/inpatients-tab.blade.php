<div x-data="{ ward: '{{ request('ward') }}', q: '{{ request('q') }}' }" class="space-y-4">
    <form method="GET" action="{{ url()->current() }}" class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col md:flex-row gap-3 md:items-center md:justify-between">
        <input type="hidden" name="tab" value="inpatients">
        <div class="flex flex-1 flex-col sm:flex-row gap-3">
            <input type="text" name="q" value="{{ request('q') }}"
                   placeholder="Search patient name or admission #..."
                   class="w-full sm:w-72 rounded-lg border-slate-300 text-sm focus:border-teal-600 focus:ring-teal-600">

            <select name="ward" class="rounded-lg border-slate-300 text-sm focus:border-teal-600 focus:ring-teal-600">
                <option value="">All Wards</option>
                @foreach($wards ?? [] as $w)
                    <option value="{{ $w->id }}" @selected(request('ward') == $w->id)>{{ $w->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <button type="submit" class="px-4 py-2 text-sm font-medium rounded-lg bg-slate-900 text-white hover:bg-slate-800">
                Filter
            </button>
            <a href="{{ url()->current() }}?tab=inpatients" class="px-3 py-2 text-sm text-slate-600 hover:text-slate-900">
                Reset
            </a>
        </div>
    </form>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Admission #</th>
                        <th class="px-4 py-3">Patient</th>
                        <th class="px-4 py-3">Ward / Bed</th>
                        <th class="px-4 py-3">LOS</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($inpatients as $admission)
                        @php
                            $days = $admission->created_at ? max(1, (int) $admission->created_at->diffInDays(now())) : 1;
                        @endphp
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-4 py-3 font-mono text-xs text-slate-700">
                                {{ $admission->admission_number ?? 'ADM-'.$admission->id }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $admission->patient->name ?? 'Patient #'.$admission->patient_id }}</div>
                                <div class="text-xs text-slate-500">{{ $admission->target_ward ?? '' }}</div>
                            </td>
                            <td class="px-4 py-3 text-slate-700">
                                {{ $admission->ward->name ?? 'Unassigned' }}
                                <span class="text-xs text-slate-400">· {{ $admission->bed->bed_number ?? 'No bed' }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 text-xs rounded-md bg-slate-100 text-slate-700">{{ $days }}d</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-0.5 text-xs font-medium rounded-full bg-teal-50 text-teal-700">
                                    {{ ucfirst($admission->status ?? 'admitted') }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                @if(Route::has('admissions.show'))
                                    <a href="{{ route('admissions.show', $admission) }}" class="text-teal-700 hover:underline font-medium">Chart</a>
                                @endif
                                @if(Route::has('admissions.discharge'))
                                    <form method="POST" action="{{ route('admissions.discharge', $admission) }}" class="inline" onsubmit="this.querySelector('button').disabled=true;">
    <input type="hidden" name="_checkin_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-rose-600 hover:underline font-medium">Discharge</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                                No active inpatients match this filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($inpatients, 'links'))
            <div class="px-4 py-3 border-t border-slate-100">
                {{ $inpatients->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>

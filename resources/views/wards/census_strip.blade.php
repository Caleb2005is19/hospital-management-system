        <!-- Inpatient Census & Utilization KPI Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="p-3.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Occupancy Rate</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <span class="text-xl font-black text-slate-900 dark:text-white">{{ $occupancyRate ?? 0 }}%</span>
                    <span class="text-[10px] font-semibold text-slate-400">({{ $occupiedBedsCount ?? 0 }}/{{ $totalBedsCount ?? 0 }} beds)</span>
                </div>
            </div>

            <div class="p-3.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Available Vacancies</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <span class="text-xl font-black text-emerald-600 dark:text-emerald-400">{{ ($totalBedsCount ?? 0) - ($occupiedBedsCount ?? 0) }}</span>
                    <span class="text-[10px] font-semibold text-emerald-500">Ready for admission</span>
                </div>
            </div>

            <div class="p-3.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Active Inpatients</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <span class="text-xl font-black text-blue-600 dark:text-blue-400">{{ $activeInpatientsCount ?? 0 }}</span>
                    <span class="text-[10px] font-semibold text-slate-400">Under care</span>
                </div>
            </div>

            <div class="p-3.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Admissions Today</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <span class="text-xl font-black text-indigo-600 dark:text-indigo-400">{{ $todayAdmissionsCount ?? 0 }}</span>
                    <span class="text-[10px] font-semibold text-slate-400">New intake</span>
                </div>
            </div>
        </div>

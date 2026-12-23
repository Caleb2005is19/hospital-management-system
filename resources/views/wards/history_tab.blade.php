        <!-- TAB 5: BED ALLOCATION & TRANSFER AUDIT HISTORY -->
        <div x-show="tab === 'history'" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                Immutable Bed & Ward Movement Log
            </h3>
            <div class="relative pl-6 border-l-2 border-slate-200 dark:border-slate-800 space-y-6">
                @forelse($admission->bedMovements as $movement)
                    <div class="relative">
                        <!-- Timeline bullet point -->
                        <div class="absolute -left-[31px] top-0.5 w-3.5 h-3.5 rounded-full border-2 border-white dark:border-slate-900 bg-blue-500"></div>
                        <div>
                            <span class="text-[11px] font-bold text-slate-500">{{ $movement->moved_at->format('d M Y, H:i') }}</span>
                            <p class="text-xs font-bold text-slate-900 dark:text-white mt-0.5">
                                @if($movement->fromBed)
                                    Transferred from <span class="text-amber-500">{{ $movement->fromBed->ward->name }} (Bed {{ $movement->fromBed->bed_number }})</span>
                                    &rarr; To <span class="text-emerald-500">{{ $movement->toBed->ward->name }} (Bed {{ $movement->toBed->bed_number }})</span>
                                @else
                                    Initial Admission &rarr; Assigned to <span class="text-emerald-500">{{ $movement->toBed->ward->name }} (Bed {{ $movement->toBed->bed_number }})</span>
                                @endif
                            </p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                Reason: <span class="text-slate-700 dark:text-slate-300 font-medium">{{ $movement->reason ?? 'Initial Intake' }}</span>
                            </p>
                            <span class="text-[10px] text-slate-400">Logged by: {{ $movement->movedBy->name ?? 'System' }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">No movement history recorded.</p>
                @endforelse
            </div>
        </div>

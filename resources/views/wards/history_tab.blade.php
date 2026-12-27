<!-- TAB: BED TRANSFER & AUDIT HISTORY -->
<div x-show="tab === 'history'" x-cloak class="hms-card overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 dark:border-[#24324B]">
        <h2 class="hms-section-title text-sm">Bed Movement &amp; Transfer Audit Trail</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400">Immutable record of initial admission and every inter-bed or inter-ward transfer</p>
    </div>

    <div class="p-5">
        <ol class="relative border-l-2 border-slate-200 dark:border-[#24324B] space-y-4 ml-2">
            @forelse($admission->bedMovements as $move)
                <li class="ml-5">
                    <span class="w-3 h-3 rounded-full bg-[#1976D2] ring-4 ring-[#E3F2FD] dark:ring-blue-950 absolute -left-[7px] mt-1.5" aria-hidden="true"></span>
                    <div class="hms-subcard p-3.5 text-xs space-y-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-bold text-slate-900 dark:text-white">
                                @if($move->fromBed)
                                    {{ $move->fromBed->ward->name ?? 'Ward' }} ({{ $move->fromBed->bed_number }})
                                    <span class="text-[#1976D2] mx-1">&rarr;</span>
                                    {{ $move->toBed->ward->name ?? 'Ward' }} ({{ $move->toBed->bed_number }})
                                @else
                                    Admitted to {{ $move->toBed->ward->name ?? 'Ward' }} &mdash; Bed {{ $move->toBed->bed_number ?? '-' }}
                                @endif
                            </p>
                            <span class="font-mono text-[11px] text-slate-500">
                                {{ $move->moved_at ? $move->moved_at->format('d M Y, H:i') : '—' }}
                            </span>
                        </div>
                        <p class="text-slate-600 dark:text-slate-300">
                            {{ $move->reason ?: 'Bed assignment' }}
                            &bull; <span class="text-slate-500">By {{ $move->movedBy->name ?? 'Staff' }}</span>
                        </p>
                    </div>
                </li>
            @empty
                <li class="ml-5 text-sm text-slate-500 italic">No bed movements recorded.</li>
            @endforelse
        </ol>
    </div>
</div>

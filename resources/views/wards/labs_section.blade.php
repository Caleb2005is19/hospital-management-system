<!-- TAB: LAB INVESTIGATIONS -->
<div x-show="tab === 'labs'" x-cloak class="space-y-4">
    <div class="hms-card overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 dark:border-[#24324B] flex items-center justify-between">
            <div>
                <h2 class="hms-section-title text-sm">Ward Laboratory Investigations</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Track sample collection, processing status, and returned results</p>
            </div>
            <button type="button" @click="labModal = true" class="hms-btn-primary py-1.5 px-3 no-print">
                <x-icon name="plus" class="w-3.5 h-3.5" />
                Order Lab
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr>
                        <th class="hms-th">Ordered</th>
                        <th class="hms-th">Investigation</th>
                        <th class="hms-th">Priority</th>
                        <th class="hms-th">Status</th>
                        <th class="hms-th">Results / Findings</th>
                        <th class="hms-th text-right no-print">Update</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                    @forelse($admission->labRequests as $lab)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70 transition">
                            <td class="hms-td text-xs whitespace-nowrap">
                                <span class="font-medium block">{{ $lab->ordered_at->format('d M, H:i') }}</span>
                                <span class="text-slate-500">By {{ $lab->orderedBy->name ?? 'Clinician' }}</span>
                            </td>
                            <td class="hms-td text-xs">
                                <span class="font-bold text-slate-900 dark:text-white block">{{ $lab->test_name }}</span>
                                @if($lab->clinical_notes)
                                    <span class="text-slate-500 italic">{{ $lab->clinical_notes }}</span>
                                @endif
                            </td>
                            <td class="hms-td">
                                <span class="{{ $lab->priority === 'stat' ? 'hms-badge-danger' : ($lab->priority === 'urgent' ? 'hms-badge-warning' : 'hms-badge-neutral') }} uppercase text-[10px]">
                                    {{ $lab->priority }}
                                </span>
                            </td>
                            <td class="hms-td">
                                <span class="{{ $lab->status === 'completed' ? 'hms-badge-success' : ($lab->status === 'sample_collected' ? 'hms-badge-cyan' : 'hms-badge-blue') }} uppercase text-[10px]">
                                    {{ str_replace('_', ' ', $lab->status) }}
                                </span>
                            </td>
                            <td class="hms-td font-mono text-xs {{ $lab->results ? 'font-bold text-[#2E7D32] dark:text-emerald-400' : 'text-slate-500 italic font-sans' }}">
                                {{ $lab->results ?? 'Awaiting result' }}
                            </td>
                            <td class="hms-td text-right whitespace-nowrap no-print">
                                @if($lab->status === 'pending')
                                    <form method="POST" action="{{ route('wards.labs.update', $lab->id) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="sample_collected">
                                        <button type="submit" class="hms-btn-secondary py-1 px-2.5">Sample Drawn</button>
                                    </form>
                                @elseif($lab->status !== 'completed')
                                    <button type="button"
                                            @click="labResultModal = true; labResultAction = {{ \Illuminate\Support\Js::from(route('wards.labs.update', $lab->id)) }}; labResultName = {{ \Illuminate\Support\Js::from($lab->test_name) }}"
                                            class="hms-btn-teal py-1 px-2.5">
                                        Record Result
                                    </button>
                                @else
                                    <span class="text-xs font-semibold text-[#2E7D32] dark:text-emerald-400">Resulted</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-10 text-center text-sm text-slate-500">No laboratory investigations ordered for this admission yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- LAB ORDER MODAL -->
<div x-cloak x-show="labModal" role="dialog" aria-modal="true" aria-labelledby="lab-order-title"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm no-print">
    <div @click.away="labModal = false" @keydown.escape.window="labModal = false"
         class="w-full max-w-md hms-card p-6 space-y-4 shadow-2xl">
        <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-[#24324B]">
            <h3 id="lab-order-title" class="text-base font-bold text-slate-900 dark:text-white">Order Bedside Lab Investigation</h3>
            <button type="button" @click="labModal = false" aria-label="Close lab order dialog" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-[#17233B]">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>

        <form method="POST" action="{{ route('wards.labs.store', $admission->id) }}" class="space-y-4">
            @csrf
            <div>
                <label for="lab-test-name" class="hms-label">Test Name *</label>
                <input id="lab-test-name" type="text" name="test_name" required list="common-ward-labs" placeholder="e.g. Full Blood Count (FBC), UECs, BS for MPs" class="hms-input">
                <datalist id="common-ward-labs">
                    <option value="Full Blood Count (CBC / FBC)">
                    <option value="Urea, Electrolytes & Creatinine (UECs)">
                    <option value="Blood Slide for Malaria Parasites (BS for MPs)">
                    <option value="Random Blood Sugar (RBS)">
                    <option value="Liver Function Tests (LFTs)">
                    <option value="C-Reactive Protein (CRP)">
                    <option value="Urinalysis (Routine & Microscopy)">
                    <option value="Blood Culture & Sensitivity">
                    <option value="Grouping & Crossmatch">
                </datalist>
            </div>
            <div>
                <label for="lab-priority" class="hms-label">Clinical Urgency *</label>
                <select id="lab-priority" name="priority" class="hms-select">
                    <option value="routine">Routine</option>
                    <option value="urgent">Urgent (Run Next)</option>
                    <option value="stat">STAT (Immediate)</option>
                </select>
            </div>
            <div>
                <label for="lab-notes" class="hms-label">Clinical Indication</label>
                <textarea id="lab-notes" name="clinical_notes" rows="2" placeholder="e.g. Rule out sepsis, monitor post-op Hb..." class="hms-input"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="labModal = false" class="hms-btn-secondary">Cancel</button>
                <button type="submit" class="hms-btn-primary">Submit Order</button>
            </div>
        </form>
    </div>
</div>

<!-- LAB RESULT ENTRY MODAL -->
<div x-cloak x-show="labResultModal" role="dialog" aria-modal="true" aria-labelledby="lab-result-title"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm no-print">
    <div @click.away="labResultModal = false" @keydown.escape.window="labResultModal = false"
         class="w-full max-w-md hms-card p-6 space-y-4 shadow-2xl">
        <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-[#24324B]">
            <div>
                <h3 id="lab-result-title" class="text-base font-bold text-slate-900 dark:text-white">Record Lab Result</h3>
                <p class="text-xs text-[#1976D2] dark:text-[#64B5F6] font-semibold mt-0.5" x-text="labResultName"></p>
            </div>
            <button type="button" @click="labResultModal = false" aria-label="Close result dialog" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-[#17233B]">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>

        <form method="POST" :action="labResultAction" class="space-y-4">
            @csrf
            <input type="hidden" name="status" value="completed">
            <div>
                <label for="lab-result-value" class="hms-label">Result / Findings *</label>
                <textarea id="lab-result-value" name="results" rows="3" required placeholder="e.g. Hb 10.4 g/dL, WBC 12.8 x10^9/L, Plt 210..." class="hms-input font-mono"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="labResultModal = false" class="hms-btn-secondary">Cancel</button>
                <button type="submit" class="hms-btn-teal">Save Result</button>
            </div>
        </form>
    </div>
</div>

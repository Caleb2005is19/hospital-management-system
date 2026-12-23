        <!-- TAB: LAB INVESTIGATIONS -->
        <div x-show="tab === 'labs'" class="space-y-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-x-auto shadow-sm">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 uppercase text-[10px]">
                        <tr>
                            <th class="p-3">Ordered At</th>
                            <th class="p-3">Test Name</th>
                            <th class="p-3">Priority</th>
                            <th class="p-3">Status</th>
                            <th class="p-3">Ordered By</th>
                            <th class="p-3">Notes / Indications</th>
                            <th class="p-3">Results</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-800 dark:text-slate-200">
                        @forelse($admission->labRequests as $lab)
                            <tr>
                                <td class="p-3 text-slate-500 whitespace-nowrap">{{ $lab->ordered_at->format('M d, H:i') }}</td>
                                <td class="p-3 font-bold text-slate-900 dark:text-white">{{ $lab->test_name }}</td>
                                <td class="p-3">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $lab->priority === 'stat' ? 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800' : ($lab->priority === 'urgent' ? 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300') }}">
                                        {{ $lab->priority }}
                                    </span>
                                </td>
                                <td class="p-3">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $lab->status === 'completed' ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800' : 'bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800' }}">
                                        {{ str_replace('_', ' ', $lab->status) }}
                                    </span>
                                </td>
                                <td class="p-3 text-slate-400">{{ $lab->orderedBy->name ?? 'Clinician' }}</td>
                                <td class="p-3 text-slate-400 truncate max-w-xs">{{ $lab->clinical_notes ?? '—' }}</td>
                                <td class="p-3 font-semibold {{ $lab->results ? 'text-emerald-500' : 'text-slate-500 italic' }}">
                                    {{ $lab->results ?? 'Awaiting Lab Processing' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="p-6 text-center text-slate-400">No laboratory investigations ordered for this admission yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- LAB ORDER MODAL -->
        <div x-cloak x-show="labModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div @click.away="labModal = false" class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 space-y-3 text-xs shadow-2xl">
                <h3 class="font-bold text-slate-900 dark:text-white">Order Laboratory Investigation</h3>
                <form method="POST" action="{{ route('wards.labs.store', $admission->id) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-500 mb-1">Investigation / Test Name</label>
                        <input type="text" name="test_name" required placeholder="e.g. Full Blood Count (FBC), UECs, Blood Slide for MPs" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 text-slate-900 dark:text-white outline-none">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-500 mb-1">Priority</label>
                        <select name="priority" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 text-slate-900 dark:text-white outline-none">
                            <option value="routine">Routine</option>
                            <option value="urgent">Urgent</option>
                            <option value="stat">STAT (Immediate)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-500 mb-1">Clinical Indication / Notes</label>
                        <textarea name="clinical_notes" rows="2" placeholder="e.g. Rule out sepsis, monitor electrolytes post-op..." class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 text-slate-900 dark:text-white outline-none"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="labModal = false" class="px-4 py-2 rounded-xl text-slate-400">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-500 text-white font-bold">Submit Order</button>
                    </div>
                </form>
            </div>
        </div>

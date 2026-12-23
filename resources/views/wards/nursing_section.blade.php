        <!-- TAB 4: NURSING CARE & HANDOVER -->
        <div x-show="tab === 'nursing'" class="space-y-4">
            @forelse($admission->nursingAssessments ?? [] as $assessment)
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 text-xs space-y-3">
                    <div class="flex justify-between border-b border-slate-800 pb-2">
                        <span class="font-bold text-indigo-400">Nurse: {{ $assessment->nurse->name ?? 'Duty Nurse' }}</span>
                        <span class="text-slate-500">{{ $assessment->assessed_at->format('d M, H:i') }}</span>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 bg-slate-800/40 p-3 rounded-xl">
                        <div><span class="text-slate-500">Fall Risk:</span> <b class="text-white">{{ $assessment->fall_risk_score ?? 'N/A' }}</b></div>
                        <div><span class="text-slate-500">Braden Score:</span> <b class="text-white">{{ $assessment->pressure_ulcer_score ?? 'N/A' }}</b></div>
                        <div><span class="text-slate-500">Fluid In:</span> <b class="text-emerald-400">{{ $assessment->fluid_intake_ml ? $assessment->fluid_intake_ml . ' ml' : 'N/A' }}</b></div>
                        <div><span class="text-slate-500">Fluid Out:</span> <b class="text-amber-400">{{ $assessment->fluid_output_ml ? $assessment->fluid_output_ml . ' ml' : 'N/A' }}</b></div>
                    </div>
                    @if($assessment->nursing_care_plan)
                        <div>
                            <span class="font-bold text-slate-400 uppercase text-[10px]">Care Plan</span>
                            <p class="mt-0.5 text-slate-300">{{ $assessment->nursing_care_plan }}</p>
                        </div>
                    @endif
                    @if($assessment->shift_handover_notes)
                        <div>
                            <span class="font-bold text-slate-400 uppercase text-[10px]">Shift Handover</span>
                            <p class="mt-0.5 text-slate-300">{{ $assessment->shift_handover_notes }}</p>
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-6 text-center text-slate-500 text-xs bg-slate-900 border border-slate-800 rounded-2xl">
                    No nursing handover notes or care plans recorded.
                </div>
            @endforelse
        </div>

        @include("wards.history_tab")

        <!-- MODAL: NURSING DOCUMENTATION -->
        <div x-cloak x-show="nursingModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60">
            <div @click.away="nursingModal = false" class="w-full max-w-md bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-3">
                <h3 class="text-sm font-bold text-white">Log Nursing Care & Handover</h3>
                <form method="POST" action="{{ route('wards.nursing.store', $admission->id) }}" class="space-y-3 text-xs">
                    @csrf
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-slate-400 mb-1">Fluid Intake (ml)</label>
                            <input type="number" name="fluid_intake_ml" placeholder="e.g. 1000" class="w-full bg-slate-800 border border-slate-700 rounded-lg p-2 text-white outline-none">
                        </div>
                        <div>
                            <label class="block text-slate-400 mb-1">Fluid Output (ml)</label>
                            <input type="number" name="fluid_output_ml" placeholder="e.g. 800" class="w-full bg-slate-800 border border-slate-700 rounded-lg p-2 text-white outline-none">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-slate-400 mb-1">Fall Risk (Morse)</label>
                            <input type="number" name="fall_risk_score" placeholder="0-125" class="w-full bg-slate-800 border border-slate-700 rounded-lg p-2 text-white outline-none">
                        </div>
                        <div>
                            <label class="block text-slate-400 mb-1">Pressure Sore (Braden)</label>
                            <input type="number" name="pressure_ulcer_score" placeholder="6-23" class="w-full bg-slate-800 border border-slate-700 rounded-lg p-2 text-white outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-slate-400 mb-1">Care Plan / Interventions</label>
                        <textarea name="nursing_care_plan" placeholder="Turn 2 hourly, monitor fluid restrictions..." class="w-full bg-slate-800 border border-slate-700 rounded-lg p-2 text-white outline-none" rows="2"></textarea>
                    </div>
                    <div>
                        <label class="block text-slate-400 mb-1">Shift Handover Notes</label>
                        <textarea name="shift_handover_notes" placeholder="Day shift summary, pending lab draws..." class="w-full bg-slate-800 border border-slate-700 rounded-lg p-2 text-white outline-none" rows="2"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="nursingModal = false" class="px-3 py-1.5 text-slate-400">Cancel</button>
                        <button type="submit" class="px-3 py-1.5 bg-indigo-600 rounded-lg font-bold text-white">Save Handover</button>
                    </div>
                </form>
            </div>
        </div>

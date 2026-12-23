<!-- Transfer Bed Modal -->
<div x-cloak x-show="transferModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
    <div @click.away="transferModal = false" class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Transfer Patient: <span class="text-blue-500" x-text="transferPatientName"></span></h3>
            <button @click="transferModal = false" class="text-slate-400 hover:text-white text-lg">&times;</button>
        </div>

        <form method="POST" :action="'/admissions/' + transferAdmissionId + '/transfer'" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">Destination Bed</label>
                <select name="new_bed_id" required class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-white outline-none">
                    <option value="">-- Choose vacant bed --</option>
                    @foreach($availableBeds as $availBed)
                        <option value="{{ $availBed->id }}">{{ $availBed->ward->name }} — Bed {{ $availBed->bed_number }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">Reason for Transfer</label>
                <input type="text" name="reason" placeholder="e.g. Clinical deterioration to ICU, step down, patient request" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-white outline-none">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" @click="transferModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-500 hover:bg-slate-800">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-500 text-white shadow-md">Confirm Transfer</button>
            </div>
        </form>
    </div>
</div>

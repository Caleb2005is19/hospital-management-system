<!-- Transfer Bed Modal -->
<div x-cloak
     x-show="transferModal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="transfer-modal-title"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm no-print">
    <div @click.away="transferModal = false"
         @keydown.escape.window="transferModal = false"
         class="w-full max-w-md hms-card p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-[#24324B]">
            <div>
                <h3 id="transfer-modal-title" class="text-base font-bold text-slate-900 dark:text-white">Transfer Patient Bed</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Moving <strong class="text-[#1976D2] dark:text-[#64B5F6]" x-text="transferPatientName"></strong></p>
            </div>
            <button type="button" @click="transferModal = false" aria-label="Close transfer dialog" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-[#17233B]">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>

        <form method="POST" :action="'/admissions/' + transferAdmissionId + '/transfer'" class="space-y-4">
            @csrf
            <div>
                <label for="transfer-new-bed" class="hms-label">Destination Bed (Clean &amp; Ready) *</label>
                <select id="transfer-new-bed" name="new_bed_id" required class="hms-select">
                    <option value="">-- Select available bed --</option>
                    @foreach($availableBeds as $availBed)
                        <option value="{{ $availBed->id }}">
                            {{ $availBed->ward->name ?? 'Ward' }} &mdash; Bed {{ $availBed->bed_number }} ({{ $availBed->ward->type ?? 'General' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="transfer-reason" class="hms-label">Clinical Reason / Handover Note</label>
                <input id="transfer-reason" type="text" name="reason" placeholder="e.g. Escalation to ICU, step-down care, isolation room" class="hms-input">
            </div>

            <label class="flex items-start gap-2.5 p-3 rounded-xl bg-[#FFF8E1] dark:bg-amber-950/30 border border-[#FFE082] dark:border-amber-800/70 cursor-pointer text-xs">
                <input type="checkbox" name="clean_old_bed" value="1" checked class="mt-0.5 rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                <span class="text-[#8D5300] dark:text-amber-200">
                    <strong>Send vacated bed to Housekeeping / Cleaning</strong><br>
                    Sanitize bed before admitting the next patient.
                </span>
            </label>

            <div class="pt-1 flex justify-end gap-2">
                <button type="button" @click="transferModal = false" class="hms-btn-secondary">Cancel</button>
                <button type="submit" class="hms-btn-primary">Confirm Transfer</button>
            </div>
        </form>
    </div>
</div>

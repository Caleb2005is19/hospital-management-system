<?php

namespace App\Http\Controllers;

use App\Models\Consultation;
use App\Models\Encounter;
use App\Models\Inventory;
use App\Models\LabTest;
use App\Models\PatientCharge;
use App\Services\ChargeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DoctorController extends Controller
{
    // Display Doctor's Consultation Queue with Awaiting Investigations tab
    public function index(Request $request)
    {
        $tab = (string) $request->input('tab', 'ready');
        if (! in_array($tab, ['ready', 'investigations'], true)) {
            $tab = 'ready';
        }

        $encounters = Encounter::with([
            'patient',
            'triage',
            'labOrders.labTest',
            'labOrders.validator',
        ])
            ->whereIn('status', ['waiting_doctor', 'in_consultation'])
            ->orderBy('created_at', 'asc')
            ->get();

        // Encounters currently in lab OR with active/completed lab investigations to review
        $awaitingInvestigations = Encounter::with([
            'patient',
            'triage',
            'consultation',
            'labOrders.labTest',
            'labOrders.validator',
        ])
            ->where(function ($q) {
                $q->where('status', 'waiting_lab')
                    ->orWhere(function ($inner) {
                        $inner->whereIn('status', ['waiting_doctor', 'in_consultation'])
                            ->whereHas('labOrders', fn ($lq) => $lq->where('status', '!=', 'cancelled'));
                    });
            })
            ->orderByDesc('updated_at')
            ->get();

        return view('doctor.queue', compact('encounters', 'awaitingInvestigations', 'tab'));
    }

    // Open Doctor Consultation Room for a patient
    public function consult($encounterId)
    {
        $encounter = Encounter::with([
            'patient',
            'triage',
            'consultation',
            'labOrders.labTest',
            'labOrders.validator',
            'labOrders.charge',
            'prescriptions.drug',
        ])->findOrFail($encounterId);

        if ($encounter->status === 'waiting_doctor') {
            $encounter->update([
                'status' => 'in_consultation',
                'assigned_doctor_id' => Auth::id(),
            ]);
        }

        $pastEncounters = Encounter::with(['triage', 'consultation'])
            ->where('patient_id', $encounter->patient_id)
            ->where('id', '!=', $encounter->id)
            ->latest()
            ->get();

        // Catalog of available lab tests and medication stock
        $availableTests = LabTest::orderBy('name', 'asc')->get();
        $availableDrugs = Inventory::where('stock_quantity', '>', 0)->orderBy('item_name', 'asc')->get();

        return view('doctor.consult', compact('encounter', 'pastEncounters', 'availableTests', 'availableDrugs'));
    }

    // Save Clinical Notes & Set Next Step in Journey
    public function store(Request $request, $encounterId)
    {
        $encounter = Encounter::findOrFail($encounterId);

        $validated = $request->validate([
            'history_presenting_illness' => 'required|string',
            'physical_examination' => 'nullable|string',
            'diagnosis' => 'required|string',
            'treatment_plan' => 'nullable|string',
            'next_action' => 'required|in:waiting_lab,waiting_pharmacy,admitted,discharged',
        ]);

        // OPD Policy: Pharmacy is the mandatory final clinical destination for every OPD patient.
        if ($encounter->type === 'OPD' && $validated['next_action'] === 'discharged') {
            return back()
                ->withErrors(['next_action' => 'Pharmacy is the final destination for every OPD patient. Please send the patient to Pharmacy for final dispensing/checkout.'])
                ->withInput();
        }

        // Save or Update Consultation Note
        Consultation::updateOrCreate(
            ['encounter_id' => $encounter->id],
            [
                'doctor_id' => Auth::id(),
                'history_presenting_illness' => $validated['history_presenting_illness'],
                'physical_examination' => $validated['physical_examination'] ?? null,
                'diagnosis' => $validated['diagnosis'],
                'treatment_plan' => $validated['treatment_plan'] ?? null,
            ]
        );

        // Transition Encounter Status
        $encounter->update([
            'status' => $validated['next_action'],
        ]);

        if ($validated['next_action'] === 'admitted' && class_exists(\App\Models\Admission::class)) {
            $cols = \Illuminate\Support\Facades\Schema::getColumnListing('admissions');
            $attrs = [
                'patient_id' => $encounter->patient_id,
                'status' => 'pending',
            ];
            if (in_array('encounter_id', $cols, true)) {
                $attrs['encounter_id'] = $encounter->id;
            }
            if (in_array('admission_date', $cols, true)) {
                $attrs['admission_date'] = now();
            }
            if (in_array('admission_number', $cols, true)) {
                $attrs['admission_number'] = 'ADM-' . now()->format('Ymd') . '-' . $encounter->id;
            }

            $existing = in_array('encounter_id', $cols, true)
                ? \App\Models\Admission::where('encounter_id', $encounter->id)->first()
                : \App\Models\Admission::where('patient_id', $encounter->patient_id)
                    ->whereIn('status', ['pending', 'admitted'])
                    ->latest('id')
                    ->first();

            if ($existing) {
                if ($existing->status === 'pending') {
                    $existing->update($attrs);
                }
            } else {
                \App\Models\Admission::create($attrs);
            }
        }

        $actionLabels = [
            'waiting_lab' => 'queued for Laboratory Investigations',
            'waiting_pharmacy' => 'queued for Pharmacy (final OPD destination)',
            'admitted' => 'marked for Ward Admission',
            'discharged' => 'discharged',
        ];

        // Auto-Post OPD Consultation Charge if not already posted and service exists
        $hasConsultCharge = PatientCharge::where('encounter_id', $encounterId)
            ->where('description', 'like', '%Consultation%')
            ->exists();

        if (! $hasConsultCharge && \App\Models\ServiceCatalogue::where('code', 'SRV-CONS-001')->where('is_active', true)->exists()) {
            ChargeService::postServiceCharge($encounterId, 'SRV-CONS-001');
        }

        return redirect()->route('doctor.queue', $validated['next_action'] === 'waiting_lab' ? ['tab' => 'investigations'] : [])
            ->with('message', "Consultation for {$encounter->patient->name} saved and patient {$actionLabels[$validated['next_action']]}.");
    }
}

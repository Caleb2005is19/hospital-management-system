<?php

namespace App\Http\Controllers;

use App\Models\Ward;
use App\Models\Bed;
use App\Models\Admission;
use App\Models\Patient;
use App\Models\InpatientVital;
use App\Models\WardRoundNote;
use App\Models\InpatientMedication;
use App\Models\MedicationAdministration;
use App\Models\NursingAssessment;
use App\Models\BedMovement;
use App\Models\InpatientLabRequest;
use Illuminate\Http\Request;

class WardController extends Controller
{
    public function index()
    {
        $wards = Ward::with(['beds.currentAdmission.patient'])->get();
        $patients = Patient::select('id', 'name', 'patient_number')->get();
        $availableBeds = Bed::where('status', 'available')->with('ward')->get();

        $totalBedsCount = Bed::count();
        $occupiedBedsCount = Bed::where('status', 'occupied')->count();
        $occupancyRate = $totalBedsCount > 0 ? round(($occupiedBedsCount / $totalBedsCount) * 100, 1) : 0;
        $todayAdmissionsCount = Admission::whereDate('admission_date', today())->count();
        $activeInpatientsCount = Admission::where('status', 'admitted')->count();

        return view('wards.index', compact(
            'wards', 'patients', 'availableBeds', 'totalBedsCount',
            'occupiedBedsCount', 'occupancyRate', 'todayAdmissionsCount', 'activeInpatientsCount'
        ));
    }

    public function storeWard(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string',
            'daily_rate' => 'required|numeric|min:0',
            'capacity' => 'required|integer|min:1',
        ]);

        $ward = Ward::create($validated);

        for ($i = 1; $i <= $ward->capacity; $i++) {
            Bed::create([
                'ward_id' => $ward->id,
                'bed_number' => strtoupper(substr($ward->type, 0, 3)) . '-' . str_pad($i, 2, '0', STR_PAD_LEFT),
                'status' => 'available',
            ]);
        }

        return back()->with('success', "Ward {$ward->name} created.");
    }

    public function admitPatient(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'bed_id' => 'required|exists:beds,id',
            'admission_reason' => 'nullable|string',
            'admission_type' => 'nullable|string',
        ]);

        $bed = Bed::findOrFail($validated['bed_id']);

        if ($bed->status !== 'available') {
            return back()->with('error', 'Bed is already occupied.');
        }

        $admission = Admission::create([
            'admission_number' => 'ADM-' . strtoupper(uniqid()),
            'patient_id' => $validated['patient_id'],
            'bed_id' => $bed->id,
            'admission_date' => now(),
            'admission_type' => $validated['admission_type'] ?? 'emergency',
            'admission_reason' => $validated['admission_reason'] ?? 'Standard Inpatient Admission',
            'doctor_id' => auth()->id(),
            'status' => 'admitted',
        ]);

        BedMovement::create([
            'admission_id' => $admission->id,
            'from_bed_id' => null,
            'to_bed_id' => $bed->id,
            'moved_by' => auth()->id(),
            'reason' => 'Initial Admission',
        ]);

        $bed->update(['status' => 'occupied']);

        return back()->with('success', 'Patient admitted.');
    }

    public function dischargePatient(Request $request, $admissionId)
    {
        $admission = Admission::findOrFail($admissionId);
        $admission->update([
            'discharge_date' => now(),
            'discharge_notes' => $request->input('discharge_notes', 'Discharged by clinician'),
            'status' => 'discharged',
        ]);

        $admission->bed->update(['status' => 'available']);

        return back()->with('success', 'Patient discharged. Bed is available.');
    }

    public function transferBed(Request $request, $admissionId)
    {
        $validated = $request->validate([
            'new_bed_id' => 'required|exists:beds,id',
            'reason' => 'nullable|string',
        ]);

        $admission = Admission::findOrFail($admissionId);
        $oldBed = $admission->bed;
        $newBed = Bed::findOrFail($validated['new_bed_id']);

        if ($newBed->status !== 'available') {
            return back()->with('error', 'Target bed is not available.');
        }

        $oldBed->update(['status' => 'available']);
        $newBed->update(['status' => 'occupied']);

        BedMovement::create([
            'admission_id' => $admission->id,
            'from_bed_id' => $oldBed->id,
            'to_bed_id' => $newBed->id,
            'moved_by' => auth()->id(),
            'reason' => $validated['reason'] ?? 'Routine Ward Transfer',
        ]);

        $admission->update(['bed_id' => $newBed->id]);

        return back()->with('success', "Transferred to Bed {$newBed->bed_number}.");
    }

    public function showChart($admissionId)
    {
        $admission = Admission::with([
            'patient', 'bed.ward', 'doctor', 'vitals.recordedBy',
            'wardNotes.clinician', 'medications.prescriber',
            'nursingAssessments.nurse', 'bedMovements.fromBed.ward',
            'bedMovements.toBed.ward', 'labRequests.orderedBy'
        ])->findOrFail($admissionId);

        return view('wards.chart', compact('admission'));
    }

    public function storeVital(Request $request, $admissionId)
    {
        $validated = $request->validate([
            'temperature' => 'nullable|numeric',
            'systolic_bp' => 'nullable|integer',
            'diastolic_bp' => 'nullable|integer',
            'pulse_rate' => 'nullable|integer',
            'respiratory_rate' => 'nullable|integer',
            'spo2' => 'nullable|integer',
            'pain_score' => 'nullable|integer|between:0,10',
            'nurse_notes' => 'nullable|string',
        ]);

        $validated['admission_id'] = $admissionId;
        $validated['recorded_by'] = auth()->id();
        $validated['recorded_at'] = now();

        InpatientVital::create($validated);

        return back()->with('success', 'Vitals logged.');
    }

    public function storeRoundNote(Request $request, $admissionId)
    {
        $validated = $request->validate([
            'subjective' => 'nullable|string',
            'objective' => 'nullable|string',
            'assessment' => 'nullable|string',
            'plan' => 'nullable|string',
        ]);

        $validated['admission_id'] = $admissionId;
        $validated['clinician_id'] = auth()->id();
        $validated['rounded_at'] = now();

        WardRoundNote::create($validated);

        return back()->with('success', 'Round note recorded.');
    }

    public function storeMedication(Request $request, $admissionId)
    {
        $validated = $request->validate([
            'drug_name' => 'required|string|max:255',
            'dosage' => 'required|string|max:100',
            'route' => 'required|string',
            'frequency' => 'required|string',
            'special_instructions' => 'nullable|string',
        ]);

        $validated['admission_id'] = $admissionId;
        $validated['prescribed_by'] = auth()->id();
        $validated['start_time'] = now();
        $validated['status'] = 'active';

        InpatientMedication::create($validated);

        return back()->with('success', 'Medication added.');
    }

    public function logMedAdministration(Request $request, $medicationId)
    {
        $validated = $request->validate([
            'status' => 'required|in:given,omitted,refused,delayed',
            'omission_reason' => 'nullable|string',
        ]);

        $medication = InpatientMedication::findOrFail($medicationId);

        MedicationAdministration::create([
            'inpatient_medication_id' => $medication->id,
            'nurse_id' => auth()->id(),
            'scheduled_time' => now(),
            'administered_time' => $validated['status'] === 'given' ? now() : null,
            'status' => $validated['status'],
            'omission_reason' => $request->input('omission_reason'),
        ]);

        return back()->with('success', 'MAR record updated.');
    }

    public function storeNursingCare(Request $request, $admissionId)
    {
        $validated = $request->validate([
            'fall_risk_score' => 'nullable|integer',
            'pressure_ulcer_score' => 'nullable|integer',
            'fluid_intake_ml' => 'nullable|integer',
            'fluid_output_ml' => 'nullable|integer',
            'nursing_care_plan' => 'nullable|string',
            'shift_handover_notes' => 'nullable|string',
        ]);

        $validated['admission_id'] = $admissionId;
        $validated['nurse_id'] = auth()->id();
        $validated['assessed_at'] = now();

        NursingAssessment::create($validated);

        return back()->with('success', 'Care logged.');
    }

    public function handoverBoard()
    {
        $admissions = Admission::where('status', 'admitted')
            ->with([
                'patient',
                'bed.ward',
                'vitals' => fn($q) => $q->latest('recorded_at')->limit(1),
                'medications' => fn($q) => $q->where('status', 'active'),
                'nurseInCharge'
            ])->get();

        return view('wards.handover', compact('admissions'));
    }

    public function acknowledgeShiftTakeover(Request $request)
    {
        $user = auth()->user();
        Admission::where('status', 'admitted')->update([
            'nurse_in_charge_id' => $user->id
        ]);

        return back()->with('success', "Shift taken over by {$user->name}.");
    }

    public function storeLabRequest(Request $request, $admissionId)
    {
        $validated = $request->validate([
            'test_name' => 'required|string|max:255',
            'priority' => 'required|in:routine,urgent,stat',
            'clinical_notes' => 'nullable|string',
        ]);

        Admission::findOrFail($admissionId);

        InpatientLabRequest::create([
            'admission_id' => $admissionId,
            'ordered_by' => auth()->id(),
            'test_name' => $validated['test_name'],
            'priority' => $validated['priority'],
            'clinical_notes' => $validated['clinical_notes'] ?? null,
            'ordered_at' => now(),
        ]);

        return back()->with('success', 'Laboratory investigation ordered.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Bed;
use App\Models\BedCleaningLog;
use App\Models\BedMovement;
use App\Models\InpatientLabRequest;
use App\Models\InpatientMedication;
use App\Models\InpatientVital;
use App\Models\Inventory;
use App\Models\MedicationAdministration;
use App\Models\NursingAssessment;
use App\Models\Patient;
use App\Models\Ward;
use App\Models\WardRoundNote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WardController extends Controller
{
    public function index()
    {
        $wards = Ward::with([
            'beds.currentAdmission.patient',
            'beds.currentAdmission.latestVital',
            'beds.currentAdmission.nurseInCharge',
            'beds.currentAdmission.labRequests' => fn ($q) => $q->where('status', '!=', 'completed'),
            'beds.currentAdmission.medications' => fn ($q) => $q->where('status', 'active'),
        ])->get();

        $patients = Patient::select('id', 'name', 'patient_number', 'allergies')
            ->orderBy('name')
            ->get();

        $availableBeds = Bed::where('status', 'available')->with('ward')->get();

        $totalBedsCount = Bed::count();
        $occupiedBedsCount = Bed::where('status', 'occupied')->count();
        $cleaningBedsCount = Bed::where('status', 'cleaning')->count();
        $maintenanceBedsCount = Bed::where('status', 'maintenance')->count();
        $availableBedsCount = $availableBeds->count();
        $occupancyRate = $totalBedsCount > 0 ? round(($occupiedBedsCount / $totalBedsCount) * 100, 1) : 0;
        $todayAdmissionsCount = Admission::whereDate('admission_date', today())->count();
        $activeInpatientsCount = Admission::where('status', 'admitted')->count();

        $highEwsCount = 0;
        $mediumEwsCount = 0;
        foreach ($wards as $ward) {
            foreach ($ward->beds as $bed) {
                $vital = $bed->currentAdmission?->latestVital;
                if ($vital) {
                    $ews = $vital->earlyWarning();
                    if ($ews['level'] === 'high') {
                        $highEwsCount++;
                    } elseif ($ews['level'] === 'medium') {
                        $mediumEwsCount++;
                    }
                }
            }
        }

        return view('wards.index', compact(
            'wards',
            'patients',
            'availableBeds',
            'totalBedsCount',
            'occupiedBedsCount',
            'cleaningBedsCount',
            'maintenanceBedsCount',
            'availableBedsCount',
            'occupancyRate',
            'todayAdmissionsCount',
            'activeInpatientsCount',
            'highEwsCount',
            'mediumEwsCount'
        ));
    }

    public function storeWard(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|max:100',
            'daily_rate' => 'required|numeric|min:0',
            'capacity' => 'required|integer|min:1|max:60',
        ]);

        $ward = DB::transaction(function () use ($validated) {
            $ward = Ward::create([
                'name' => $validated['name'],
                'type' => $validated['type'],
                'daily_rate' => $validated['daily_rate'],
                'capacity' => $validated['capacity'],
                'status' => 'active',
            ]);

            $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $ward->type) ?: 'BED', 0, 3));
            for ($i = 1; $i <= $ward->capacity; $i++) {
                Bed::create([
                    'ward_id' => $ward->id,
                    'bed_number' => $prefix . '-' . str_pad($i, 2, '0', STR_PAD_LEFT),
                    'status' => 'available',
                ]);
            }

            return $ward;
        });

        return back()->with('success', "Ward \"{$ward->name}\" opened with {$ward->capacity} ready beds.");
    }

    public function updateBedStatus(Request $request, $bedId)
    {
        $validated = $request->validate([
            'status' => 'required|in:available,cleaning,maintenance',
            'remarks' => 'nullable|string|max:300',
        ]);

        $bed = Bed::findOrFail($bedId);

        if ($bed->status === 'occupied') {
            return back()->with('error', "Bed {$bed->bed_number} is currently occupied. Discharge or transfer the patient first.");
        }

        DB::transaction(function () use ($bed, $validated) {
            $oldStatus = $bed->status;
            $bed->update([
                'status' => $validated['status'],
                'notes' => $validated['remarks'] ?? null,
            ]);

            if ($validated['status'] === 'cleaning') {
                BedCleaningLog::create([
                    'bed_id' => $bed->id,
                    'housekeeper_id' => auth()->id(),
                    'started_at' => now(),
                    'status' => 'in_progress',
                    'remarks' => $validated['remarks'] ?? 'Marked for terminal cleaning & linen change',
                ]);
            } elseif ($oldStatus === 'cleaning' && $validated['status'] === 'available') {
                $openLog = BedCleaningLog::where('bed_id', $bed->id)
                    ->where('status', 'in_progress')
                    ->latest('started_at')
                    ->first();

                if ($openLog) {
                    $openLog->update([
                        'completed_at' => now(),
                        'status' => 'completed',
                        'remarks' => $validated['remarks'] ?? $openLog->remarks,
                    ]);
                }
            }
        });

        $labels = [
            'available' => "Bed {$bed->bed_number} is now clean and ready for admission.",
            'cleaning' => "Bed {$bed->bed_number} sent to Housekeeping for turnaround cleaning.",
            'maintenance' => "Bed {$bed->bed_number} placed out of service for maintenance.",
        ];

        return back()->with('success', $labels[$validated['status']]);
    }

    public function admitPatient(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'bed_id' => 'required|exists:beds,id',
            'admission_reason' => 'nullable|string|max:500',
            'admission_type' => 'nullable|in:emergency,elective,transfer',
        ]);

        try {
            $message = DB::transaction(function () use ($validated) {
                $bed = Bed::lockForUpdate()->with('ward')->findOrFail($validated['bed_id']);

                if ($bed->status !== 'available') {
                    throw new \RuntimeException("Bed {$bed->bed_number} is not available for admission.");
                }

                $alreadyAdmitted = Admission::where('patient_id', $validated['patient_id'])
                    ->where('status', 'admitted')
                    ->exists();

                if ($alreadyAdmitted) {
                    throw new \RuntimeException('This patient is already admitted to another bed. Transfer them instead.');
                }

                $admission = Admission::create([
                    'admission_number' => 'ADM-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4)),
                    'patient_id' => $validated['patient_id'],
                    'bed_id' => $bed->id,
                    'admission_date' => now(),
                    'admission_type' => $validated['admission_type'] ?? 'emergency',
                    'admission_reason' => ($validated['admission_reason'] ?? null) ?: 'Inpatient Observation & Management',
                    'doctor_id' => auth()->id(),
                    'nurse_in_charge_id' => auth()->user()?->role() === 'nurse' ? auth()->id() : null,
                    'status' => 'admitted',
                ]);

                BedMovement::create([
                    'admission_id' => $admission->id,
                    'from_bed_id' => null,
                    'to_bed_id' => $bed->id,
                    'moved_by' => auth()->id(),
                    'reason' => 'Initial Admission (' . ucfirst($admission->admission_type) . ')',
                ]);

                $bed->update(['status' => 'occupied', 'notes' => null]);

                $patientName = Patient::whereKey($validated['patient_id'])->value('name') ?? 'Patient';

                return "{$patientName} admitted to {$bed->ward?->name} — Bed {$bed->bed_number}.";
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }

    public function dischargePatient(Request $request, $admissionId)
    {
        $validated = $request->validate([
            'discharge_notes' => 'nullable|string|max:1000',
            'send_to_cleaning' => 'nullable|boolean',
        ]);

        $admission = Admission::with(['patient', 'bed'])->findOrFail($admissionId);

        if ($admission->status === 'discharged') {
            return back()->with('error', 'Patient has already been discharged.');
        }

        $nextBedStatus = $request->boolean('send_to_cleaning', true) ? 'cleaning' : 'available';

        DB::transaction(function () use ($admission, $validated, $nextBedStatus) {
            $admission->update([
                'discharge_date' => now(),
                'discharge_notes' => $validated['discharge_notes'] ?: 'Discharged home in stable condition',
                'status' => 'discharged',
            ]);

            $admission->bed?->update(['status' => $nextBedStatus]);

            if ($nextBedStatus === 'cleaning' && $admission->bed) {
                BedCleaningLog::create([
                    'bed_id' => $admission->bed->id,
                    'housekeeper_id' => auth()->id(),
                    'started_at' => now(),
                    'status' => 'in_progress',
                    'remarks' => "Post-discharge turnaround after {$admission->patient?->name}",
                ]);
            }
        });

        $bedMsg = $nextBedStatus === 'cleaning'
            ? "Bed {$admission->bed?->bed_number} flagged for housekeeping cleaning."
            : "Bed {$admission->bed?->bed_number} marked ready for admission.";

        return redirect()->route('wards.index')->with('success', "{$admission->patient?->name} discharged. {$bedMsg}");
    }

    public function transferBed(Request $request, $admissionId)
    {
        $validated = $request->validate([
            'new_bed_id' => 'required|exists:beds,id',
            'reason' => 'nullable|string|max:300',
            'clean_old_bed' => 'nullable|boolean',
        ]);

        try {
            $message = DB::transaction(function () use ($admissionId, $validated, $request) {
                $admission = Admission::lockForUpdate()->with(['patient', 'bed'])->findOrFail($admissionId);
                $oldBed = $admission->bed;
                $newBed = Bed::lockForUpdate()->with('ward')->findOrFail($validated['new_bed_id']);

                if ($newBed->status !== 'available') {
                    throw new \RuntimeException("Destination bed {$newBed->bed_number} is not available.");
                }

                $oldBedStatus = $request->boolean('clean_old_bed', true) ? 'cleaning' : 'available';
                $oldBed?->update(['status' => $oldBedStatus]);
                $newBed->update(['status' => 'occupied', 'notes' => null]);

                BedMovement::create([
                    'admission_id' => $admission->id,
                    'from_bed_id' => $oldBed?->id,
                    'to_bed_id' => $newBed->id,
                    'moved_by' => auth()->id(),
                    'reason' => $validated['reason'] ?: 'Clinical ward transfer',
                ]);

                $admission->update(['bed_id' => $newBed->id]);

                return "{$admission->patient?->name} transferred to {$newBed->ward?->name} — Bed {$newBed->bed_number}.";
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }

    public function showChart($admissionId)
    {
        $admission = Admission::with([
            'patient',
            'bed.ward',
            'doctor',
            'nurseInCharge',
            'vitals.recordedBy',
            'wardNotes.clinician',
            'medications.prescriber',
            'medications.administrations.nurse',
            'nursingAssessments.nurse',
            'bedMovements.fromBed.ward',
            'bedMovements.toBed.ward',
            'bedMovements.movedBy',
            'labRequests.orderedBy',
        ])->findOrFail($admissionId);

        $availableBeds = Bed::where('status', 'available')->with('ward')->get();
        $availableDrugs = Inventory::orderBy('item_name')->pluck('item_name');

        $totalIntake = (int) $admission->nursingAssessments->sum('fluid_intake_ml');
        $totalOutput = (int) $admission->nursingAssessments->sum('fluid_output_ml');
        $netFluidBalance = $totalIntake - $totalOutput;

        return view('wards.chart', compact(
            'admission',
            'availableBeds',
            'availableDrugs',
            'totalIntake',
            'totalOutput',
            'netFluidBalance'
        ));
    }

    public function storeVital(Request $request, $admissionId)
    {
        $validated = $request->validate([
            'temperature' => 'nullable|numeric|between:30,45',
            'systolic_bp' => 'nullable|integer|between:40,300',
            'diastolic_bp' => 'nullable|integer|between:20,200',
            'pulse_rate' => 'nullable|integer|between:20,260',
            'respiratory_rate' => 'nullable|integer|between:4,80',
            'spo2' => 'nullable|integer|between:30,100',
            'pain_score' => 'nullable|integer|between:0,10',
            'nurse_notes' => 'nullable|string|max:500',
        ]);

        Admission::findOrFail($admissionId);

        $vital = InpatientVital::create([
            ...$validated,
            'admission_id' => $admissionId,
            'recorded_by' => auth()->id(),
            'recorded_at' => now(),
        ]);

        $ews = $vital->earlyWarning();
        $note = in_array($ews['level'], ['high', 'medium'], true)
            ? "Observations saved — EWS {$ews['score']}: {$ews['label']}."
            : "Observations saved (EWS {$ews['score']} — {$ews['label']}).";

        return back()->with('success', $note);
    }

    public function storeRoundNote(Request $request, $admissionId)
    {
        $validated = $request->validate([
            'subjective' => 'nullable|string|max:1500',
            'objective' => 'nullable|string|max:1500',
            'assessment' => 'nullable|string|max:1000',
            'plan' => 'nullable|string|max:1500',
        ]);

        if (! array_filter($validated)) {
            return back()->with('error', 'Please fill in at least one SOAP section before saving.');
        }

        Admission::findOrFail($admissionId);

        WardRoundNote::create([
            ...$validated,
            'admission_id' => $admissionId,
            'clinician_id' => auth()->id(),
            'rounded_at' => now(),
        ]);

        return back()->with('success', 'Ward round SOAP note recorded.');
    }

    public function storeMedication(Request $request, $admissionId)
    {
        $validated = $request->validate([
            'drug_name' => 'required|string|max:255',
            'dosage' => 'required|string|max:100',
            'route' => 'required|string|max:50',
            'frequency' => 'required|string|max:50',
            'special_instructions' => 'nullable|string|max:500',
        ]);

        Admission::findOrFail($admissionId);

        InpatientMedication::create([
            ...$validated,
            'admission_id' => $admissionId,
            'prescribed_by' => auth()->id(),
            'start_time' => now(),
            'status' => 'active',
        ]);

        return back()->with('success', "{$validated['drug_name']} charted on Treatment Sheet (MAR).");
    }

    public function discontinueMedication(Request $request, $medicationId)
    {
        $medication = InpatientMedication::findOrFail($medicationId);
        $medication->update([
            'status' => 'discontinued',
            'end_time' => now(),
        ]);

        return back()->with('success', "{$medication->drug_name} discontinued and stopped on MAR.");
    }

    public function logMedAdministration(Request $request, $medicationId)
    {
        $validated = $request->validate([
            'status' => 'required|in:given,omitted,refused,delayed',
            'omission_reason' => 'nullable|string|max:300',
        ]);

        $medication = InpatientMedication::findOrFail($medicationId);

        MedicationAdministration::create([
            'inpatient_medication_id' => $medication->id,
            'nurse_id' => auth()->id(),
            'scheduled_time' => now(),
            'administered_time' => $validated['status'] === 'given' ? now() : null,
            'status' => $validated['status'],
            'omission_reason' => $validated['omission_reason'] ?? null,
        ]);

        $labels = [
            'given' => "Dose of {$medication->drug_name} signed as Given.",
            'omitted' => "Dose of {$medication->drug_name} logged as Omitted.",
            'refused' => "Dose of {$medication->drug_name} logged as Patient Refused.",
            'delayed' => "Dose of {$medication->drug_name} marked Delayed.",
        ];

        return back()->with('success', $labels[$validated['status']]);
    }

    public function storeNursingCare(Request $request, $admissionId)
    {
        $validated = $request->validate([
            'fall_risk_score' => 'nullable|integer|between:0,125',
            'pressure_ulcer_score' => 'nullable|integer|between:6,23',
            'fluid_intake_ml' => 'nullable|integer|min:0|max:20000',
            'fluid_output_ml' => 'nullable|integer|min:0|max:20000',
            'nursing_care_plan' => 'nullable|string|max:1500',
            'shift_handover_notes' => 'nullable|string|max:1000',
        ]);

        Admission::findOrFail($admissionId);

        NursingAssessment::create([
            ...$validated,
            'admission_id' => $admissionId,
            'nurse_id' => auth()->id(),
            'assessed_at' => now(),
        ]);

        return back()->with('success', 'Nursing care & fluid balance (I/O) entry saved.');
    }

    public function handoverBoard()
    {
        $admissions = Admission::where('status', 'admitted')
            ->with([
                'patient',
                'bed.ward',
                'doctor',
                'nurseInCharge',
                'vitals' => fn ($q) => $q->latest('recorded_at')->limit(1),
                'medications' => fn ($q) => $q->where('status', 'active'),
                'labRequests' => fn ($q) => $q->where('status', '!=', 'completed'),
                'nursingAssessments' => fn ($q) => $q->latest('assessed_at')->limit(5),
                'wardNotes' => fn ($q) => $q->latest('rounded_at')->limit(1),
            ])
            ->get()
            ->sortByDesc(function (Admission $adm) {
                $vital = $adm->vitals->first();

                return $vital ? $vital->earlyWarning()['score'] : -1;
            })
            ->values();

        return view('wards.handover', compact('admissions'));
    }

    public function acknowledgeShiftTakeover(Request $request)
    {
        $user = auth()->user();
        $count = Admission::where('status', 'admitted')->update([
            'nurse_in_charge_id' => $user->id,
        ]);

        return back()->with('success', "Shift handover accepted by {$user->name} ({$count} active inpatients).");
    }

    public function storeLabRequest(Request $request, $admissionId, \App\Services\LabWorkflowService $labService)
    {
        $validated = $request->validate([
            'test_name' => 'required|string|max:255',
            'lab_test_id' => 'nullable|exists:lab_tests,id',
            'priority' => 'required|in:routine,urgent,stat',
            'clinical_notes' => 'nullable|string|max:500',
        ]);

        $admission = Admission::findOrFail($admissionId);

        $ipLab = $labService->createOrderForAdmission(
            admission: $admission,
            testName: $validated['test_name'],
            actor: auth()->user(),
            priority: $validated['priority'],
            clinicalNotes: $validated['clinical_notes'] ?? null,
            labTestId: isset($validated['lab_test_id']) ? (int) $validated['lab_test_id'] : null
        );

        $billingNote = $ipLab->lab_order_id ? ' (linked to Lab Queue & billed)' : '';

        return back()->with('success', strtoupper($validated['priority']) . " lab request submitted: {$ipLab->test_name}{$billingNote}.");
    }

    public function updateLabRequest(Request $request, $labRequestId)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,sample_collected,in_progress,completed',
            'results' => 'nullable|string|max:1000',
        ]);

        $lab = InpatientLabRequest::findOrFail($labRequestId);

        $lab->update([
            'status' => $validated['status'],
            'results' => $validated['results'] ?? $lab->results,
            'completed_at' => $validated['status'] === 'completed' ? now() : $lab->completed_at,
        ]);

        return back()->with('success', "Investigation \"{$lab->test_name}\" updated to " . str_replace('_', ' ', $validated['status']) . '.');
    }
}

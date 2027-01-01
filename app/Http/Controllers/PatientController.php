<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Encounter;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    // Search patients or list recent
    public function index(Request $request)
    {
        $query = $request->input('search');

        $patients = Patient::when($query, function ($q) use ($query) {
            $like = '%'.$query.'%';
            $q->where(function ($inner) use ($like) {
                $inner->where('national_id', 'like', $like)
                    ->orWhere('patient_number', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('name', 'like', $like);
            });
        })->latest()->paginate(10);

        return view('reception.patients', compact('patients', 'query'));
    }

    // Store new patient and automatically start an encounter
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'national_id' => 'nullable|string|unique:patients,national_id',
            'gender' => 'required|in:Male,Female,Other',
            'dob' => 'nullable|date',
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string',
            'next_of_kin_name' => 'nullable|string',
            'next_of_kin_phone' => 'nullable|string',
            'allergies' => 'nullable|string',
            'encounter_type' => 'required|in:OPD,IPD,ER',
        ]);

        // Auto-generate globally-unique Patient Number across tenants
        $nextPatientId = ((int) Patient::withoutGlobalScope('hospital')->max('id')) + 1;
        $patientNumber = 'PT-' . date('Y') . '-' . str_pad($nextPatientId, 4, '0', STR_PAD_LEFT);

        $patient = Patient::create([
            'hospital_id' => auth()->user()?->hospital_id,
            'patient_number' => $patientNumber,
            'national_id' => $validated['national_id'] ?? null,
            'name' => $validated['name'],
            'gender' => $validated['gender'],
            'dob' => $validated['dob'] ?? null,
            'phone' => $validated['phone'],
            'address' => $validated['address'] ?? null,
            'next_of_kin_name' => $validated['next_of_kin_name'] ?? null,
            'next_of_kin_phone' => $validated['next_of_kin_phone'] ?? null,
            'allergies' => $validated['allergies'] ?? null,
        ]);

        // Create initial visit / encounter
        $nextEncounterId = ((int) Encounter::withoutGlobalScope('hospital')->max('id')) + 1;
        $encounterNumber = 'ENC-' . date('Y') . '-' . str_pad($nextEncounterId, 5, '0', STR_PAD_LEFT);
        $__checkinToken = $request->input('_checkin_token');
        if ($__checkinToken && ! \Illuminate\Support\Facades\Cache::add("checkin_lock:{$__checkinToken}", 1, now()->addSeconds(30))) {
            return back()->with('warning', 'Check-in already submitted.');
        }

        $__patientId = $patient->id ?? $validated['patient_id'] ?? $request->input('patient_id');
        if ($__patientId) {
            $__openStatuses = ['waiting_triage', 'in_triage', 'waiting_doctor', 'in_consultation', 'waiting_lab', 'waiting_pharmacy', 'admitted'];
            $__openEncounter = \App\Models\Encounter::where('patient_id', $__patientId)
                ->whereIn('status', $__openStatuses)
                ->latest('id')
                ->first();
            if ($__openEncounter) {
                return back()->withErrors(["encounter" => "Patient already has an active encounter (#{$__openEncounter->id}, status: {$__openEncounter->status})."])->withInput();
            }
        }


        Encounter::create([
            'patient_id' => $patient->id,
            'encounter_number' => $encounterNumber,
            'type' => $validated['encounter_type'],
            'status' => 'waiting_triage', // Sends patient to Nurse Triage
        ]);

        return redirect()->route('patients.index')->with('message', "Patient {$patient->name} ({$patient->patient_number}) registered & queued for Triage.");
    }

    // Start a new encounter for an existing patient
    public function startEncounter(Request $request, $id)
    {
        $patient = Patient::findOrFail($id);

        $request->validate([
            'encounter_type' => 'required|in:OPD,IPD,ER',
        ]);

        $nextEncounterId = ((int) Encounter::withoutGlobalScope('hospital')->max('id')) + 1;
        $encounterNumber = 'ENC-' . date('Y') . '-' . str_pad($nextEncounterId, 5, '0', STR_PAD_LEFT);

        
        $__openStatuses = ['waiting_triage', 'in_triage', 'waiting_doctor', 'in_consultation', 'waiting_lab', 'waiting_pharmacy', 'admitted'];
        $__openEncounter = Encounter::where('patient_id', $patient->id)
            ->whereIn('status', $__openStatuses)
            ->latest('id')
            ->first();
        if ($__openEncounter) {
            return back()->withErrors([
                'encounter' => "Patient already has an active encounter (#{$__openEncounter->id}, status: {$__openEncounter->status}).",
            ])->withInput();
        }
Encounter::create([
            'patient_id' => $patient->id,
            'encounter_number' => $encounterNumber,
            'type' => $request->encounter_type,
            'status' => 'waiting_triage',
        ]);

        return redirect()->route('patients.index')->with('message', "New {$request->encounter_type} encounter created for {$patient->name}. Queued for Triage.");
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Vital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PatientHistoryController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->input('search');

        $patients = Patient::when($query, function ($q) use ($query) {
            $like = '%'.$query.'%';
            $q->where(function ($inner) use ($like) {
                $inner->where('patient_number', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('national_id', 'like', $like);
            });
        })->withCount('encounters')->latest()->paginate(15);

        return view('patients.records', compact('patients', 'query'));
    }

    public function show($id)
    {
        $hasEncounterVitals = Schema::hasColumn('vitals', 'encounter_id');

        $relations = [
            'consultation',
            'prescriptions.drug',
            'labOrders'
        ];

        if ($hasEncounterVitals) {
            $relations[] = 'vitals';
        }

        $patient = Patient::with([
            'encounters' => function ($q) use ($relations) {
                $q->with($relations)->latest();
            }
        ])->findOrFail($id);

        $patientVitals = null;
        if (!$hasEncounterVitals && Schema::hasTable('vitals')) {
            $patientVitals = Vital::where('patient_id', $patient->id)->latest()->get();
        }

        return view('patients.history', compact('patient', 'patientVitals'));
    }

    public function apiHistory($id)
    {
        $patient = Patient::with('encounters.doctor', 'encounters.consultation')->findOrFail($id);
        return response()->json($patient);
    }
}

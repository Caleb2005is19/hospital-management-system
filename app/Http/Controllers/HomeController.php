<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Bed;
use App\Models\Encounter;
use App\Models\FinancialAdjustment;
use App\Models\Inventory;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\PatientCharge;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class HomeController extends Controller
{
    /**
     * Primary Portal Router based on authenticated user role
     */
    public function index()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        $usertype = $user->usertype;

        // 0. Overall SaaS System Administrator Control Center
        if ($usertype === 'system_admin') {
            return redirect()->route('platform.dashboard');
        }

        // 1. Hospital Manager / Administrator Command Center
        if (in_array($usertype, ['admin', 'hospital_manager'], true)) {
            $hospital = $user->hospital;
            $hospitalId = (int) $user->hospital_id;
            $totalRevenue = (float) Payment::where('status', 'completed')->sum('amount');
            $totalBilled = (float) PatientCharge::whereNotIn('status', ['reversed', 'waived'])->sum('total_price');
            $pendingReceivables = max(0, $totalBilled - $totalRevenue);
            $activeClinicians = User::where('hospital_id', $hospitalId)
                ->whereIn('usertype', ['doctor', 'nurse', 'lab_tech', 'lab_manager', 'pharmacist', 'ward_manager', 'radiologist'])
                ->where('is_active', true)
                ->count();
            $registeredPatients = Patient::count();
            $totalVisits = Encounter::count();
            $appointmentsCount = Appointment::count();

            $totalBeds = Bed::count();
            $occupiedBeds = Bed::where('status', 'occupied')->count();
            $availableBeds = Bed::where('status', 'available')->count();
            $cleaningBeds = Bed::where('status', 'cleaning')->count();
            $maintenanceBeds = Bed::where('status', 'maintenance')->count();
            $occupancyRate = $totalBeds > 0 ? round(($occupiedBeds / $totalBeds) * 100) : 0;

            $pendingLabCount = LabOrder::whereNotIn('status', ['completed', 'released', 'cancelled'])->count();
            $pendingRxCount = Prescription::where('status', 'pending')->count();
            $lowStockCount = Inventory::where('stock_quantity', '<=', 30)->count();
            $pendingAdjustments = FinancialAdjustment::where('approval_status', 'pending')->count();

            $criticalInpatients = Admission::where('status', 'admitted')
                ->with(['patient', 'bed.ward', 'latestVital'])
                ->get()
                ->filter(function (Admission $adm) {
                    $v = $adm->latestVital;

                    return $v && in_array($v->earlyWarning()['level'], ['high', 'medium'], true);
                })
                ->values();

            $stageCounts = [
                'waiting_triage' => Encounter::where('status', 'waiting_triage')->count(),
                'waiting_doctor' => Encounter::whereIn('status', ['waiting_doctor', 'in_consultation'])->count(),
                'waiting_lab' => Encounter::where('status', 'waiting_lab')->count(),
                'waiting_pharmacy' => Encounter::where('status', 'waiting_pharmacy')->count(),
                'waiting_billing' => Encounter::where('status', 'waiting_billing')->count(),
                'discharged' => Encounter::where('status', 'discharged')->count(),
            ];

            $encounters = Encounter::with(['patient'])
                ->latest('updated_at')
                ->take(10)
                ->get();

            return view('admin.home', compact(
                'hospital',
                'totalRevenue',
                'totalBilled',
                'pendingReceivables',
                'activeClinicians',
                'registeredPatients',
                'totalVisits',
                'appointmentsCount',
                'encounters',
                'stageCounts',
                'totalBeds',
                'occupiedBeds',
                'availableBeds',
                'cleaningBeds',
                'maintenanceBeds',
                'occupancyRate',
                'pendingLabCount',
                'pendingRxCount',
                'lowStockCount',
                'pendingAdjustments',
                'criticalInpatients'
            ));
        }

        // 2. Doctor / Clinician Queue
        if ($usertype === 'doctor') {
            return redirect()->route('doctor.queue');
        }

        // 3. Nurse & Triage Station
        if ($usertype === 'nurse') {
            return redirect()->route('triage.index');
        }

        // 4. Laboratory Diagnostics Station (Tech & Manager)
        if (in_array($usertype, ['lab_tech', 'lab_manager'], true)) {
            return redirect()->route('lab.index');
        }

        // 4b. Ward Manager
        if ($usertype === 'ward_manager') {
            return redirect()->route('wards.index');
        }

        // 5. Pharmacy & Dispensary Station
        if ($usertype === 'pharmacist') {
            return redirect()->route('pharmacy.index');
        }

        // 6. Billing & Revenue Desk
        if ($usertype === 'cashier') {
            return redirect()->route('billing.index');
        }

        // 7. Reception & Registration Desk
        if ($usertype === 'receptionist') {
            return redirect()->route('patients.index');
        }

        // 8. Patient Client Portal (Default / Regular Users)
        $appointments = Appointment::where('patient_id', $user->id)
            ->orWhere('email', $user->email)
            ->latest()
            ->get();

        return view('dashboard', compact('appointments'));
    }

    /**
     * Show form to add new hospital staff / employee (Admin Only)
     */
    public function add_doctor_view()
    {
        if (!Auth::check() || Auth::user()->usertype !== 'admin') {
            return redirect()->back()->with('error', 'Unauthorized access. Administrator privileges required.');
        }

        return view('admin.add_doctor');
    }

    /**
     * Save new hospital staff member
     */
    public function upload_doctor(Request $request)
    {
        if (!Auth::check() || Auth::user()->usertype !== 'admin') {
            return redirect()->back()->with('error', 'Unauthorized action.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:20',
            'usertype' => 'required|string|in:admin,doctor,nurse,pharmacist,receptionist,lab_tech,cashier',
            'department' => 'nullable|string|max:100',
            'password' => 'required|string|min:6',
        ]);

        $user = new User();
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'];
        $user->usertype = $validated['usertype'];
        $user->department = $validated['department'] ?? null;
        $user->password = Hash::make($validated['password']);
        $user->save();

        return redirect()->route('dashboard')->with('message', "New staff member ({$user->name}) added and activated successfully!");
    }

    /**
     * Handle Patient Outpatient Appointment Booking Request
     */
    public function upload_appointment(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'time' => 'required',
            'reason' => 'required|string|max:500',
        ]);

        $appointment = new Appointment();
        $appointment->patient_id = Auth::id();
        $appointment->name = Auth::user()->name;
        $appointment->email = Auth::user()->email;
        $appointment->phone = Auth::user()->phone ?? 'N/A';
        $appointment->date = $validated['date'];
        $appointment->time = $validated['time'];
        $appointment->reason = $validated['reason'];
        $appointment->status = 'In Progress';
        $appointment->save();

        return redirect()->back()->with('message', 'Your appointment request has been submitted to the clinic.');
    }

    /**
     * Generate & Download PDF Clinical Summary / Prescription Slip
     */
    public function print_pdf($id)
    {
        $appointment = Appointment::findOrFail($id);
        $user = Auth::user();
        $ownsAppointment = (int) $appointment->patient_id === (int) $user->id
            || ($appointment->email && $appointment->email === $user->email);

        if (! $ownsAppointment && ! $user->hasAnyRole(['admin', 'doctor', 'nurse', 'receptionist'])) {
            abort(403);
        }

        return view('pdf_view', compact('appointment'));
    }
}

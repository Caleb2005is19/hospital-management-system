<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Models\Appointment;
use App\Models\Bill;
use Illuminate\Support\Facades\Auth; // <--- This was the missing fix

class AdminController extends Controller
{
    // 1. Show the Form to Add a User
    public function add_doctor_view()
    {
        return view('admin.add_doctor');
    }

    // 2. Save the New Employee to Database
    public function store_employee(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'phone' => 'required|string|max:255',
            'room' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'usertype' => 'required|string|in:doctor,nurse,pharmacist,lab_tech,cashier,receptionist,admin',
            'password' => 'required|string|min:8',
        ]);

        $user = new User;

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'];
        $user->room = $validated['room'] ?? null;
        $user->department = $validated['department'] ?? null;
        $user->usertype = $validated['usertype'];
        $user->password = Hash::make($validated['password']);

        $user->save();

        return redirect()->back()->with('message', 'Employee Added Successfully!');
    }

    // 3. Super Admin Dashboard Logic
    public function index()
    {
        if (Auth::id()) {
            if (Auth::user()->usertype == 'admin') {

                // 1. Key Metrics (Counters)
                $total_doctors = User::where('usertype', 'doctor')->count();
                $total_patients = User::where('usertype', 'patient')->count();
                $total_appointments = Appointment::count();

                // 2. Financials (Total Earnings)
                $total_revenue = Bill::sum('total_amount');

                // 3. Chart Data (Appointment Status)
                $status_counts = [
                    'approved' => Appointment::where('status', 'approved')->count(),
                    'canceled' => Appointment::where('status', 'canceled')->count(),
                    'completed' => Appointment::where('status', 'completed')->count(),
                ];

                return view('admin.home', compact('total_doctors', 'total_patients', 'total_appointments', 'total_revenue', 'status_counts'));
            } else {
                return redirect()->back();
            }
        } else {
            return redirect('login');
        }
    }
    // 4. Show All Employees (Doctors, Nurses, etc.)
    public function show_employees()
    {
        // Get everyone who is NOT a patient
        $employees = User::where('usertype', '!=', 'patient')->get();
        return view('admin.show_employees', compact('employees'));
    }

    // 5. Delete an Employee

    public function delete_employee(Request $request, $id)
    {
        $request->validate([
            'admin_password' => 'required|string',
        ]);

        if (!Hash::check($request->admin_password, auth()->user()->password)) {
            return back()->with('error', 'Authorization failed: Incorrect admin password. Employee was not deleted.');
        }

        if ($id == auth()->id()) {
            return back()->with('error', 'Action rejected: You cannot delete your own active administrator account.');
        }

        $user = User::findOrFail($id);

        if ($user->usertype === 'admin' && User::where('usertype', 'admin')->count() <= 1) {
            return back()->with('error', 'The last administrator account cannot be removed.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('employees.index')->with('message', "Staff member {$name} has been removed.");
    }

    public function edit_employee_view($id)
    {
        $user = User::findOrFail($id);
        return view('admin.update_employee', compact('user'));
    }

    public function edit_employee(Request $request, $id)
    {
        $request->validate([
            'admin_password' => 'required|string',
            'name'           => 'required|string|max:255',
            'email'          => 'required|string|email|max:255|unique:users,email,' . $id,
            'usertype'       => 'required|string|in:doctor,nurse,pharmacist,lab_tech,cashier,receptionist,admin',
            'phone'          => 'nullable|string|max:255',
            'department'     => 'nullable|string|max:255',
            'room'           => 'nullable|string|max:255',
            'password'       => 'nullable|string|min:8',
        ]);

        if (!Hash::check($request->admin_password, auth()->user()->password)) {
            return back()->withErrors(['admin_password' => 'Authorization failed: Incorrect admin password.'])->withInput();
        }

        $user = User::findOrFail($id);

        if ($user->usertype === 'admin' && $request->usertype !== 'admin' && User::where('usertype', 'admin')->count() <= 1) {
            return back()->withErrors(['usertype' => 'The last administrator cannot be demoted.'])->withInput();
        }

        $user->name       = $request->name;
        $user->email      = $request->email;
        $user->phone      = $request->phone;
        $user->usertype   = $request->usertype;
        $user->department = $request->department;
        $user->room       = $request->room;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return redirect()->route('employees.index')->with('message', "Staff profile for {$user->name} updated successfully.");
    }
}

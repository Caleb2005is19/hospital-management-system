<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use App\Models\Department;
use App\Models\User;
use App\Services\ModuleEntitlementService;
use App\Support\ModuleRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Hospital Manager operational configuration for their own facility only.
 * Never grants access to platform-wide hospitals, suites, or module overrides.
 */
class DepartmentController extends Controller
{
    public function index(ModuleEntitlementService $entitlements)
    {
        $hospital = Auth::user()->hospital;
        $departments = Department::with('head')->orderBy('name')->get();
        $staff = User::where('hospital_id', $hospital?->id)
            ->where('usertype', '!=', 'patient')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $enabledModules = $hospital ? $entitlements->enabledModules($hospital) : [];
        $moduleLabels = collect($enabledModules)->mapWithKeys(fn ($k) => [$k => ModuleRegistry::label($k)]);

        return view('admin.departments', compact('departments', 'staff', 'hospital', 'moduleLabels'));
    }

    public function store(Request $request)
    {
        $hospitalId = (int) Auth::user()->hospital_id;

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:32',
                'alpha_dash',
                Rule::unique('departments', 'code')->where('hospital_id', $hospitalId),
            ],
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'head_user_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('hospital_id', $hospitalId),
            ],
        ]);

        $dept = Department::create([
            'hospital_id' => $hospitalId,
            'code' => strtoupper($validated['code']),
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'head_user_id' => $validated['head_user_id'] ?? null,
            'is_active' => true,
        ]);

        AdminAuditLog::record(
            action: 'department.created',
            summary: "Created department {$dept->code} — {$dept->name}.",
            severity: 'info',
            targetType: 'Department',
            targetId: $dept->id,
            targetLabel: $dept->code
        );

        return back()->with('message', "Department {$dept->name} added.");
    }

    public function update(Request $request, Department $department)
    {
        $hospitalId = (int) Auth::user()->hospital_id;

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'head_user_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('hospital_id', $hospitalId),
            ],
            'is_active' => 'nullable|boolean',
        ]);

        $department->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'head_user_id' => $validated['head_user_id'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $department->is_active,
        ]);

        return back()->with('message', "Updated department {$department->name}.");
    }

    public function updateHospitalSettings(Request $request)
    {
        $hospital = Auth::user()->hospital;
        abort_unless($hospital, 403);

        // Hospital Managers can ONLY update operational profile fields — never suite_id, code, or is_active.
        $validated = $request->validate([
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:32',
            'address' => 'nullable|string|max:500',
            'billing_policy' => 'required|in:post_on_confirm,prepay,allow_credit',
        ]);

        $hospital->update($validated);

        AdminAuditLog::record(
            action: 'hospital.settings_updated',
            summary: "Updated operational settings for {$hospital->name} (billing policy: {$hospital->billing_policy}).",
            severity: 'info',
            targetType: 'Hospital',
            targetId: $hospital->id,
            targetLabel: $hospital->code
        );

        return back()->with('message', 'Facility operational settings saved.');
    }
}

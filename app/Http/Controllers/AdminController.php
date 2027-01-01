<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    private const ALLOWED_ROLES = [
        'doctor',
        'nurse',
        'lab_manager',
        'lab_tech',
        'pharmacist',
        'radiologist',
        'ward_manager',
        'cashier',
        'receptionist',
        'hospital_manager',
        'admin',
    ];

    private function hospitalId(): int
    {
        $hospitalId = Auth::user()?->hospital_id;
        abort_unless($hospitalId, 403, 'Your account is not assigned to a hospital.');

        return (int) $hospitalId;
    }

    private function scopedStaffQuery()
    {
        return User::where('hospital_id', $this->hospitalId())
            ->whereNotIn('usertype', ['patient', 'system_admin']);
    }

    public function add_doctor_view()
    {
        return view('admin.add_doctor');
    }

    public function store_employee(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users,email',
            'phone' => 'required|string|max:25',
            'room' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:100',
            'usertype' => 'required|string|in:' . implode(',', self::ALLOWED_ROLES),
            'password' => ['required', 'string', Password::min(8)],
        ]);

        $user = new User();
        $user->hospital_id = $this->hospitalId();
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'];
        $user->room = $validated['room'] ?? null;
        $user->department = $validated['department'] ?? null;
        $user->usertype = $validated['usertype'];
        $user->is_active = true;
        $user->email_verified_at = now();
        $user->password = Hash::make($validated['password']);
        $user->save();

        AdminAuditLog::record(
            action: 'staff.created',
            summary: "Created staff account for {$user->name} ({$user->usertype}).",
            severity: in_array($user->usertype, ['admin', 'hospital_manager'], true) ? 'warning' : 'info',
            targetType: 'User',
            targetId: (int) $user->id,
            targetLabel: $user->email,
            meta: ['role' => $user->usertype, 'department' => $user->department]
        );

        return redirect()->route('employees.index')
            ->with('message', "Staff account for {$user->name} ({$user->usertype}) created and activated.");
    }

    public function index()
    {
        return redirect()->route('dashboard');
    }

    public function show_employees(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $roleFilter = (string) $request->input('role', 'all');
        $statusFilter = (string) $request->input('status', 'all');

        $query = $this->scopedStaffQuery();

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('department', 'like', $like);
            });
        }

        if ($roleFilter !== 'all' && in_array($roleFilter, self::ALLOWED_ROLES, true)) {
            $query->where('usertype', $roleFilter);
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $employees = $query->orderByDesc('is_active')->orderBy('name')->get();

        $allStaff = $this->scopedStaffQuery()->get();
        $roleCounts = $allStaff->groupBy('usertype')->map->count();
        $activeCount = $allStaff->where('is_active', true)->count();
        $inactiveCount = $allStaff->where('is_active', false)->count();

        $sessionCounts = collect();
        if (Schema::hasTable('sessions')) {
            $staffIds = $allStaff->pluck('id');
            $sessionCounts = DB::table('sessions')
                ->whereIn('user_id', $staffIds)
                ->select('user_id', DB::raw('COUNT(*) as total'))
                ->groupBy('user_id')
                ->pluck('total', 'user_id');
        }

        return view('admin.show_employees', compact(
            'employees',
            'search',
            'roleFilter',
            'statusFilter',
            'roleCounts',
            'activeCount',
            'inactiveCount',
            'sessionCounts'
        ));
    }

    public function edit_employee_view($id)
    {
        $user = $this->scopedStaffQuery()->findOrFail($id);

        return view('admin.update_employee', compact('user'));
    }

    public function edit_employee(Request $request, $id)
    {
        $validated = $request->validate([
            'admin_password' => 'required|string',
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users,email,' . $id,
            'usertype' => 'required|string|in:' . implode(',', self::ALLOWED_ROLES),
            'phone' => 'nullable|string|max:25',
            'department' => 'nullable|string|max:100',
            'room' => 'nullable|string|max:100',
            'password' => ['nullable', 'string', Password::min(8)],
        ]);

        if (! Hash::check($validated['admin_password'], Auth::user()->password)) {
            return back()->withErrors(['admin_password' => 'Authorization failed: Incorrect administrator password.'])->withInput();
        }

        $user = $this->scopedStaffQuery()->findOrFail($id);
        $oldRole = $user->usertype;

        if ((int) $user->id === (int) Auth::id() && ! in_array($validated['usertype'], ['admin', 'hospital_manager'], true)) {
            return back()->withErrors(['usertype' => 'You cannot remove administrator access from your own active account.'])->withInput();
        }

        if (in_array($oldRole, ['admin', 'hospital_manager'], true) && ! in_array($validated['usertype'], ['admin', 'hospital_manager'], true)) {
            $otherActiveAdmins = $this->scopedStaffQuery()
                ->whereIn('usertype', ['admin', 'hospital_manager'])
                ->where('is_active', true)
                ->where('id', '!=', $user->id)
                ->count();
            if ($otherActiveAdmins === 0) {
                return back()->withErrors(['usertype' => 'The last active hospital administrator cannot be demoted.'])->withInput();
            }
        }

        $passwordChanged = $request->filled('password');
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? null;
        $user->usertype = $validated['usertype'];
        $user->department = $validated['department'] ?? null;
        $user->room = $validated['room'] ?? null;

        if ($passwordChanged) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        // Force re-login if role or password changed for another user
        if (($oldRole !== $user->usertype || $passwordChanged) && (int) $user->id !== (int) Auth::id()) {
            $this->terminateSessionsForUser((int) $user->id);
        }

        AdminAuditLog::record(
            action: $oldRole !== $user->usertype ? 'staff.role_changed' : ($passwordChanged ? 'staff.password_reset' : 'staff.updated'),
            summary: "Updated profile for {$user->name}"
                . ($oldRole !== $user->usertype ? " (role: {$oldRole} → {$user->usertype})" : '')
                . ($passwordChanged ? ' [password reset]' : '') . '.',
            severity: ($oldRole !== $user->usertype || $passwordChanged) ? 'warning' : 'info',
            targetType: 'User',
            targetId: (int) $user->id,
            targetLabel: $user->email
        );

        return redirect()->route('employees.index')
            ->with('message', "Staff profile for {$user->name} updated successfully.");
    }

    public function deactivate_employee(Request $request, $id)
    {
        $validated = $request->validate([
            'admin_password' => 'required|string',
            'deactivation_reason' => 'nullable|string|max:500',
        ]);

        if (! Hash::check($validated['admin_password'], Auth::user()->password)) {
            return back()->with('error', 'Authorization failed: Incorrect administrator password.');
        }

        if ((int) $id === (int) Auth::id()) {
            return back()->with('error', 'You cannot deactivate your own active administrator account.');
        }

        $user = $this->scopedStaffQuery()->findOrFail($id);

        if (in_array($user->usertype, ['admin', 'hospital_manager'], true)) {
            $otherActiveAdmins = $this->scopedStaffQuery()
                ->whereIn('usertype', ['admin', 'hospital_manager'])
                ->where('is_active', true)
                ->where('id', '!=', $user->id)
                ->count();
            if ($otherActiveAdmins === 0) {
                return back()->with('error', 'The last active hospital administrator account cannot be deactivated.');
            }
        }

        $user->forceFill([
            'is_active' => false,
            'deactivated_at' => now(),
            'deactivated_by' => Auth::id(),
            'deactivation_reason' => $validated['deactivation_reason'] ?: 'Deactivated by administrator',
        ])->save();

        $revoked = $this->terminateSessionsForUser((int) $user->id);

        AdminAuditLog::record(
            action: 'staff.deactivated',
            summary: "Deactivated {$user->name} ({$user->usertype}) and revoked {$revoked} active session(s).",
            severity: 'warning',
            targetType: 'User',
            targetId: (int) $user->id,
            targetLabel: $user->email,
            meta: ['reason' => $user->deactivation_reason, 'sessions_revoked' => $revoked]
        );

        return redirect()->route('employees.index')
            ->with('message', "{$user->name} has been deactivated and signed out. All clinical and financial records remain intact.");
    }

    public function reactivate_employee(Request $request, $id)
    {
        $validated = $request->validate([
            'admin_password' => 'required|string',
        ]);

        if (! Hash::check($validated['admin_password'], Auth::user()->password)) {
            return back()->with('error', 'Authorization failed: Incorrect administrator password.');
        }

        $user = $this->scopedStaffQuery()->findOrFail($id);
        $user->forceFill([
            'is_active' => true,
            'deactivated_at' => null,
            'deactivated_by' => null,
            'deactivation_reason' => null,
        ])->save();

        AdminAuditLog::record(
            action: 'staff.reactivated',
            summary: "Reactivated staff account for {$user->name} ({$user->usertype}).",
            severity: 'info',
            targetType: 'User',
            targetId: (int) $user->id,
            targetLabel: $user->email
        );

        return redirect()->route('employees.index')
            ->with('message', "{$user->name} has been reactivated and can sign in again.");
    }

    public function revoke_user_sessions(Request $request, $id)
    {
        $user = $this->scopedStaffQuery()->findOrFail($id);

        if ((int) $user->id === (int) Auth::id()) {
            return back()->with('error', 'Use Log Out to end your own current session.');
        }

        $revoked = $this->terminateSessionsForUser((int) $user->id);

        AdminAuditLog::record(
            action: 'security.sessions_revoked',
            summary: "Force-terminated {$revoked} active session(s) for {$user->name}.",
            severity: 'warning',
            targetType: 'User',
            targetId: (int) $user->id,
            targetLabel: $user->email
        );

        return back()->with('message', "Terminated {$revoked} active session(s) for {$user->name}.");
    }

    public function delete_employee(Request $request, $id)
    {
        $request->validate([
            'admin_password' => 'required|string',
        ]);

        if (! Hash::check($request->admin_password, Auth::user()->password)) {
            return back()->with('error', 'Authorization failed: Incorrect administrator password.');
        }

        if ((int) $id === (int) Auth::id()) {
            return back()->with('error', 'You cannot delete your own active administrator account.');
        }

        $user = $this->scopedStaffQuery()->findOrFail($id);

        if (in_array($user->usertype, ['admin', 'hospital_manager'], true) && $this->scopedStaffQuery()->whereIn('usertype', ['admin', 'hospital_manager'])->where('is_active', true)->count() <= 1) {
            return back()->with('error', 'The last active hospital administrator account cannot be removed.');
        }

        $name = $user->name;
        $email = $user->email;
        $role = $user->usertype;

        try {
            $user->delete();
        } catch (QueryException $e) {
            // Preserve EHR/financial integrity instead of throwing a 500 error.
            return back()->with(
                'error',
                "Cannot permanently delete {$name} because they are linked to historical clinical or financial records. Use \"Deactivate\" instead to revoke access safely while preserving audit trails."
            );
        }

        $this->terminateSessionsForUser((int) $id);

        AdminAuditLog::record(
            action: 'staff.deleted',
            summary: "Permanently deleted unused staff account {$name} ({$role}).",
            severity: 'critical',
            targetType: 'User',
            targetId: (int) $id,
            targetLabel: $email
        );

        return redirect()->route('employees.index')
            ->with('message', "Unused staff account {$name} has been permanently removed.");
    }

    private function terminateSessionsForUser(int $userId): int
    {
        if (! Schema::hasTable('sessions')) {
            return 0;
        }

        return DB::table('sessions')->where('user_id', $userId)->delete();
    }
}

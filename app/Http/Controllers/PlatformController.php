<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use App\Models\Hospital;
use App\Models\Patient;
use App\Models\Suite;
use App\Models\User;
use App\Services\ModuleEntitlementService;
use App\Support\ModuleRegistry;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Overall System Administrator (SaaS Platform Owner) Control Center.
 *
 * Strictly restricted to `system_admin`. Manages hospitals, suites, custom
 * module entitlements, platform users, and platform audit logs without
 * granting routine browsing access to hospital patient records.
 */
class PlatformController extends Controller
{
    public function __construct(private readonly ModuleEntitlementService $entitlements)
    {
    }

    public function dashboard()
    {
        return TenantContext::withoutTenantScope(function () {
            $hospitals = Hospital::with(['suite.modules', 'moduleOverrides'])
                ->withCount(['users', 'patients', 'encounters'])
                ->orderBy('name')
                ->get();

            $suites = Suite::with('modules')
                ->withCount('hospitals')
                ->orderByDesc('is_system')
                ->orderBy('name')
                ->get();

            $stats = [
                'total_hospitals' => $hospitals->count(),
                'active_hospitals' => $hospitals->where('is_active', true)->count(),
                'total_suites' => $suites->count(),
                'total_modules' => count(ModuleRegistry::all()),
                'total_users' => User::where('usertype', '!=', 'patient')->count(),
                'aggregate_patients' => Patient::withoutGlobalScope('hospital')->count(),
            ];

            $recentAudit = AdminAuditLog::withoutGlobalScope('hospital')
                ->with('actor')
                ->latest('id')
                ->take(12)
                ->get();

            return view('platform.dashboard', compact('hospitals', 'suites', 'stats', 'recentAudit'));
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Hospital / Tenant Management
    |--------------------------------------------------------------------------
    */
    public function hospitals(Request $request)
    {
        $search = trim((string) $request->input('search', ''));

        $hospitals = TenantContext::withoutTenantScope(function () use ($search) {
            $query = Hospital::with(['suite.modules', 'moduleOverrides'])
                ->withCount(['users', 'patients', 'encounters']);

            if ($search !== '') {
                $like = '%' . $search . '%';
                $query->where(function ($q) use ($like) {
                    $q->where('name', 'like', $like)
                        ->orWhere('code', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            }

            return $query->orderByDesc('is_active')->orderBy('name')->get();
        });

        $suites = Suite::where('is_active', true)->orderBy('name')->get();

        return view('platform.hospitals', compact('hospitals', 'suites', 'search'));
    }

    public function storeHospital(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:32|alpha_dash|unique:hospitals,code',
            'facility_type' => 'required|in:clinic,medium_hospital,referral_hospital',
            'suite_id' => 'required|exists:suites,id',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:32',
            'address' => 'nullable|string|max:500',
            'billing_policy' => 'required|in:post_on_confirm,prepay,allow_credit',
            'manager_name' => 'nullable|string|max:255',
            'manager_email' => 'nullable|email|max:255|unique:users,email',
            'manager_password' => ['nullable', 'string', Password::min(8)],
        ]);

        $hospital = DB::transaction(function () use ($validated) {
            $slug = Str::slug($validated['name']);
            $baseSlug = $slug ?: strtolower($validated['code']);
            $suffix = 1;
            while (Hospital::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . (++$suffix);
            }

            $hospital = Hospital::create([
                'code' => strtoupper($validated['code']),
                'name' => trim($validated['name']),
                'slug' => $slug,
                'facility_type' => $validated['facility_type'],
                'suite_id' => $validated['suite_id'],
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'billing_policy' => $validated['billing_policy'],
                'is_active' => true,
                'created_by' => auth()->id(),
            ]);

            if (! empty($validated['manager_email']) && ! empty($validated['manager_password'])) {
                $manager = new User();
                $manager->name = $validated['manager_name'] ?: "{$hospital->name} Manager";
                $manager->email = strtolower($validated['manager_email']);
                $manager->phone = $validated['phone'] ?? null;
                $manager->department = 'Administration';
                $manager->usertype = 'hospital_manager';
                $manager->hospital_id = $hospital->id;
                $manager->is_active = true;
                $manager->email_verified_at = now();
                $manager->password = Hash::make($validated['manager_password']);
                $manager->save();
            }

            return $hospital;
        });

        AdminAuditLog::record(
            action: 'platform.hospital_created',
            summary: "Registered hospital {$hospital->name} ({$hospital->code}) on suite #{$hospital->suite_id}.",
            severity: 'info',
            targetType: 'Hospital',
            targetId: $hospital->id,
            targetLabel: $hospital->code,
            hospitalId: null
        );

        return redirect()->route('platform.hospitals.show', $hospital->id)
            ->with('message', "Hospital \"{$hospital->name}\" registered successfully.");
    }

    public function showHospital(Hospital $hospital)
    {
        $hospital->load(['suite.modules', 'moduleOverrides']);
        $suites = Suite::with('modules')->where('is_active', true)->orderBy('name')->get();
        $enabledModules = $this->entitlements->enabledModules($hospital);
        $groupedModules = ModuleRegistry::grouped();
        $staff = User::where('hospital_id', $hospital->id)
            ->where('usertype', '!=', 'patient')
            ->orderBy('name')
            ->get();

        $overrides = $hospital->moduleOverrides->pluck('is_enabled', 'module_key')->all();

        $usage = TenantContext::withoutTenantScope(fn () => [
            'patients' => Patient::withoutGlobalScope('hospital')->where('hospital_id', $hospital->id)->count(),
            'encounters' => \App\Models\Encounter::withoutGlobalScope('hospital')->where('hospital_id', $hospital->id)->count(),
            'staff' => $staff->count(),
            'departments' => \App\Models\Department::withoutGlobalScope('hospital')->where('hospital_id', $hospital->id)->count(),
        ]);

        return view('platform.hospital_show', compact(
            'hospital',
            'suites',
            'enabledModules',
            'groupedModules',
            'overrides',
            'staff',
            'usage'
        ));
    }

    public function updateHospital(Request $request, Hospital $hospital)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'facility_type' => 'required|in:clinic,medium_hospital,referral_hospital',
            'suite_id' => 'required|exists:suites,id',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:32',
            'address' => 'nullable|string|max:500',
            'billing_policy' => 'required|in:post_on_confirm,prepay,allow_credit',
        ]);

        $oldSuiteId = $hospital->suite_id;
        $hospital->update($validated);

        AdminAuditLog::record(
            action: $oldSuiteId != $hospital->suite_id ? 'platform.suite_assigned' : 'platform.hospital_updated',
            summary: "Updated hospital {$hospital->name} ({$hospital->code})" . ($oldSuiteId != $hospital->suite_id ? " — suite #{$oldSuiteId} → #{$hospital->suite_id}" : '') . '.',
            severity: $oldSuiteId != $hospital->suite_id ? 'warning' : 'info',
            targetType: 'Hospital',
            targetId: $hospital->id,
            targetLabel: $hospital->code,
            hospitalId: null
        );

        return back()->with('message', "Updated {$hospital->name} settings and suite assignment.");
    }

    public function toggleHospital(Hospital $hospital)
    {
        $hospital->update(['is_active' => ! $hospital->is_active]);
        $state = $hospital->is_active ? 'activated' : 'deactivated';

        AdminAuditLog::record(
            action: "platform.hospital_{$state}",
            summary: "Hospital {$hospital->name} ({$hospital->code}) {$state}.",
            severity: 'warning',
            targetType: 'Hospital',
            targetId: $hospital->id,
            targetLabel: $hospital->code,
            hospitalId: null
        );

        return back()->with('message', "{$hospital->name} has been {$state}.");
    }

    public function updateHospitalOverrides(Request $request, Hospital $hospital)
    {
        $selectedKeys = (array) $request->input('modules', []);
        $overrides = [];

        foreach (ModuleRegistry::keys() as $key) {
            $overrides[$key] = in_array($key, $selectedKeys, true);
        }

        $errors = $this->entitlements->saveHospitalOverrides($hospital, $overrides, auth()->id());
        if (! empty($errors)) {
            return back()->withErrors(['modules' => $errors])->withInput();
        }

        AdminAuditLog::record(
            action: 'platform.hospital_modules_updated',
            summary: "Updated custom module entitlements for {$hospital->name} (" . count($selectedKeys) . ' enabled).',
            severity: 'warning',
            targetType: 'Hospital',
            targetId: $hospital->id,
            targetLabel: $hospital->code,
            meta: ['modules' => array_values($selectedKeys)],
            hospitalId: null
        );

        return back()->with('message', "Custom module configuration saved for {$hospital->name}.");
    }

    /*
    |--------------------------------------------------------------------------
    | Suite & Module Registry Management
    |--------------------------------------------------------------------------
    */
    public function suites()
    {
        $suites = Suite::with('modules')
            ->withCount('hospitals')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        $groupedModules = ModuleRegistry::grouped();

        return view('platform.suites', compact('suites', 'groupedModules'));
    }

    public function storeSuite(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'slug' => 'required|string|max:64|alpha_dash|unique:suites,slug',
            'description' => 'nullable|string|max:500',
            'modules' => 'required|array|min:1',
            'modules.*' => 'string',
            'auto_deps' => 'nullable|boolean',
        ]);

        $suite = Suite::create([
            'slug' => strtolower($validated['slug']),
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_system' => false,
            'is_active' => true,
            'created_by' => auth()->id(),
        ]);

        $errors = $this->entitlements->syncSuiteModules(
            $suite,
            $validated['modules'],
            $request->boolean('auto_deps', false)
        );

        if (! empty($errors)) {
            $suite->delete();

            return back()->withErrors(['modules' => $errors])->withInput();
        }

        AdminAuditLog::record(
            action: 'platform.suite_created',
            summary: "Created suite \"{$suite->name}\" ({$suite->slug}) with " . $suite->modules()->count() . ' modules.',
            severity: 'info',
            targetType: 'Suite',
            targetId: $suite->id,
            targetLabel: $suite->slug,
            hospitalId: null
        );

        return back()->with('message', "Suite \"{$suite->name}\" created successfully.");
    }

    public function updateSuite(Request $request, Suite $suite)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'modules' => 'required|array|min:1',
            'modules.*' => 'string',
            'is_active' => 'nullable|boolean',
            'auto_deps' => 'nullable|boolean',
        ]);

        $errors = $this->entitlements->syncSuiteModules(
            $suite,
            $validated['modules'],
            $request->boolean('auto_deps', false)
        );

        if (! empty($errors)) {
            return back()->withErrors(['modules' => $errors])->withInput();
        }

        $suite->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $suite->is_active,
        ]);

        AdminAuditLog::record(
            action: 'platform.suite_updated',
            summary: "Updated suite \"{$suite->name}\" ({$suite->slug}) — " . $suite->modules()->count() . ' modules enabled.',
            severity: 'warning',
            targetType: 'Suite',
            targetId: $suite->id,
            targetLabel: $suite->slug,
            hospitalId: null
        );

        return back()->with('message', "Suite \"{$suite->name}\" updated.");
    }

    public function auditLogs(Request $request)
    {
        $search = trim((string) $request->input('search', ''));

        $logs = TenantContext::withoutTenantScope(function () use ($search) {
            $query = AdminAuditLog::withoutGlobalScope('hospital')->with('actor');
            if ($search !== '') {
                $like = '%' . $search . '%';
                $query->where(function ($q) use ($like) {
                    $q->where('summary', 'like', $like)
                        ->orWhere('action', 'like', $like)
                        ->orWhere('target_label', 'like', $like);
                });
            }

            return $query->latest('id')->paginate(30)->withQueryString();
        });

        return view('platform.audit', compact('logs', 'search'));
    }
}

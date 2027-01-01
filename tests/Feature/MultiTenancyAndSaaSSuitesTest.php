<?php

namespace Tests\Feature;

use App\Models\Hospital;
use App\Models\LabOrder;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\PatientCharge;
use App\Models\Suite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiTenancyAndSaaSSuitesTest extends TestCase
{
    use RefreshDatabase;

    private function makeHospital(string $code, string $name, string $suiteSlug): Hospital
    {
        $suite = Suite::where('slug', $suiteSlug)->firstOrFail();

        return Hospital::create([
            'code' => $code,
            'name' => $name,
            'slug' => strtolower($code),
            'facility_type' => $suiteSlug === 'clinic' ? 'clinic' : 'referral_hospital',
            'suite_id' => $suite->id,
            'billing_policy' => 'post_on_confirm',
            'is_active' => true,
        ]);
    }

    private function makeUser(string $role, string $email, ?int $hospitalId): User
    {
        $user = new User();
        $user->name = ucfirst(str_replace('_', ' ', $role)) . ' ' . $email;
        $user->email = $email;
        $user->password = 'password';
        $user->usertype = $role;
        $user->hospital_id = $hospitalId;
        $user->is_active = true;
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }

    public function test_system_admin_and_hospital_manager_role_separation(): void
    {
        $hospA = $this->makeHospital('HOSP-A', 'Alpha Hospital', 'large_hospital');
        $sysAdmin = $this->makeUser('system_admin', 'sysadmin@platform.test', null);
        $managerA = $this->makeUser('hospital_manager', 'mgr@alpha.test', $hospA->id);

        // System Admin lands on Platform Control Center & can view hospitals/suites
        $this->actingAs($sysAdmin)->get('/home')->assertRedirect(route('platform.dashboard'));
        $this->actingAs($sysAdmin)->get(route('platform.dashboard'))->assertOk()->assertSee('Platform Control Center');
        $this->actingAs($sysAdmin)->get(route('platform.hospitals.index'))->assertOk()->assertSee('Alpha Hospital');
        $this->actingAs($sysAdmin)->get(route('platform.suites.index'))->assertOk()->assertSee('Clinic Suite');

        // System Admin CANNOT browse hospital patient records directly (privacy boundary)
        $this->actingAs($sysAdmin)->get(route('patients.index'))->assertForbidden();
        $this->actingAs($sysAdmin)->get(route('lab.index'))->assertForbidden();
        $this->actingAs($sysAdmin)->get(route('billing.index'))->assertForbidden();

        // Hospital Manager accesses their own facility management
        $this->actingAs($managerA)->get('/home')->assertOk()->assertSee('Alpha Hospital');
        $this->actingAs($managerA)->get(route('admin.departments.index'))->assertOk();
        $this->actingAs($managerA)->get(route('employees.index'))->assertOk();

        // Hospital Manager MUST NOT access ANY platform routes
        $this->actingAs($managerA)->get(route('platform.dashboard'))->assertForbidden();
        $this->actingAs($managerA)->get(route('platform.hospitals.index'))->assertForbidden();
        $this->actingAs($managerA)->get(route('platform.suites.index'))->assertForbidden();
        $this->actingAs($managerA)->post(route('platform.suites.store'), [
            'name' => 'Hack', 'slug' => 'hack', 'modules' => ['registration'],
        ])->assertForbidden();

        // Hospital Manager CANNOT create a system_admin user
        $this->actingAs($managerA)->post(route('employees.store'), [
            'name' => 'Rogue Admin',
            'email' => 'rogue@alpha.test',
            'phone' => '+254700000001',
            'usertype' => 'system_admin',
            'password' => 'StrongPass123',
        ])->assertSessionHasErrors('usertype');
        $this->assertDatabaseMissing('users', ['email' => 'rogue@alpha.test']);
    }

    public function test_suite_entitlements_enforce_backend_access_and_dependencies(): void
    {
        $sysAdmin = $this->makeUser('system_admin', 'sys@suites.test', null);
        $clinic = $this->makeHospital('CLN-01', 'Sunrise Clinic', 'clinic');
        $clinicManager = $this->makeUser('hospital_manager', 'mgr@sunrise.test', $clinic->id);

        // Clinic Suite allows OPD, Lab, Pharmacy, Billing
        $this->actingAs($clinicManager)->get(route('patients.index'))->assertOk();
        $this->actingAs($clinicManager)->get(route('lab.index'))->assertOk();
        $this->actingAs($clinicManager)->get(route('pharmacy.index'))->assertOk();
        $this->actingAs($clinicManager)->get(route('billing.index'))->assertOk();

        // Clinic Suite MUST block Wards/Inpatient & Revenue Control via direct URL (403!)
        $this->actingAs($clinicManager)->get(route('wards.index'))->assertForbidden();
        $this->actingAs($clinicManager)->get(route('wards.handover'))->assertForbidden();
        $this->actingAs($clinicManager)->get(route('revenue.index'))->assertForbidden();

        // Dependency validation blocks creating a suite with pharmacy without inventory
        $this->actingAs($sysAdmin)->post(route('platform.suites.store'), [
            'name' => 'Broken Suite',
            'slug' => 'broken-suite',
            'modules' => ['registration', 'pharmacy'],
        ])->assertSessionHasErrors('modules');
        $this->assertDatabaseMissing('suites', ['slug' => 'broken-suite']);

        // Valid Custom Suite succeeds
        $this->actingAs($sysAdmin)->post(route('platform.suites.store'), [
            'name' => 'Medium Diagnostics Suite',
            'slug' => 'medium-diag',
            'modules' => ['registration', 'outpatient', 'laboratory', 'billing', 'revenue_control'],
        ])->assertRedirect();
        $this->assertDatabaseHas('suites', ['slug' => 'medium-diag']);

        // Per-hospital custom override enables wards + registration cleanly
        $this->actingAs($sysAdmin)->put(route('platform.hospitals.modules', $clinic->id), [
            'modules' => ['registration', 'outpatient', 'laboratory', 'pharmacy', 'inventory', 'billing', 'wards', 'reports'],
        ])->assertRedirect();

        $this->actingAs($clinicManager->fresh())->get(route('wards.index'))->assertOk();
    }

    public function test_strict_multi_hospital_data_isolation(): void
    {
        $hospA = $this->makeHospital('ISO-A', 'Facility Alpha', 'large_hospital');
        $hospB = $this->makeHospital('ISO-B', 'Facility Beta', 'large_hospital');

        $managerA = $this->makeUser('hospital_manager', 'mgr@isoa.test', $hospA->id);
        $managerB = $this->makeUser('hospital_manager', 'mgr@isob.test', $hospB->id);

        // Register Patient & Lab Order in Hospital B
        $patientB = Patient::create([
            'hospital_id' => $hospB->id,
            'patient_number' => 'PT-B-0001',
            'name' => 'Secret Beta Patient',
            'gender' => 'Male',
            'phone' => '+254722222222',
        ]);
        $testB = LabTest::create([
            'hospital_id' => $hospB->id,
            'name' => 'Beta Confidential Test',
            'code' => 'LAB-BETA-1',
            'price' => 999,
            'is_active' => true,
        ]);
        $orderB = LabOrder::create([
            'hospital_id' => $hospB->id,
            'order_number' => 'LO-BETA-001',
            'patient_id' => $patientB->id,
            'lab_test_id' => $testB->id,
            'status' => 'confirmed',
        ]);
        PatientCharge::create([
            'hospital_id' => $hospB->id,
            'charge_number' => 'CHG-BETA-001',
            'patient_id' => $patientB->id,
            'lab_order_id' => $orderB->id,
            'description' => 'Lab: Beta Confidential Test',
            'quantity' => 1,
            'unit_price' => 999,
            'total_price' => 999,
            'status' => 'posted',
        ]);

        // Hospital A CANNOT see Hospital B's patient in list, search, EHR, or JSON API
        $this->actingAs($managerA)->get(route('patients.index'))->assertOk()->assertDontSee('Secret Beta Patient');
        $this->actingAs($managerA)->get(route('patients.history', $patientB->id))->assertNotFound();
        $this->actingAs($managerA)->get(route('patients.api.history', $patientB->id))->assertNotFound();

        // Hospital A CANNOT see Hospital B's lab order or staff
        $this->actingAs($managerA)->get(route('lab.index'))->assertOk()->assertDontSee('LO-BETA-001');
        $this->actingAs($managerA)->get(route('employees.index'))->assertOk()->assertDontSee('mgr@isob.test');

        // Hospital A CANNOT edit or deactivate Hospital B's manager
        $this->actingAs($managerA)->post(route('employees.deactivate', $managerB->id), [
            'admin_password' => 'password',
        ])->assertNotFound();
        $this->assertTrue($managerB->fresh()->isActive());

        // Deactivating Hospital B locks out Hospital B's manager immediately
        $hospB->update(['is_active' => false]);
        $this->actingAs($managerB->fresh())->get('/home')->assertRedirect(route('login'));
    }
}

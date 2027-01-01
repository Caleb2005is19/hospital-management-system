<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\ServiceCatalogue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSuiteTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email, string $password = 'password'): User
    {
        $user = new User();
        $user->name = ucfirst($role) . ' User';
        $user->email = $email;
        $user->password = $password;
        $user->usertype = $role;
        $user->hospital_id = \App\Models\Hospital::defaultId();
        $user->is_active = true;
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }

    public function test_non_admins_cannot_access_admin_suite_routes(): void
    {
        $doctor = $this->makeUser('doctor', 'doc@test.ke');

        $this->actingAs($doctor)->get(route('employees.index'))->assertForbidden();
        $this->actingAs($doctor)->get(route('admin.services.index'))->assertForbidden();
        $this->actingAs($doctor)->get(route('admin.security.index'))->assertForbidden();
        $this->actingAs($doctor)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($doctor)->get(route('admin.reports.export', 'staff'))->assertForbidden();
    }

    public function test_staff_lifecycle_deactivation_blocks_login_and_preserves_records(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.ke', 'AdminSecret123');
        $doctor = $this->makeUser('doctor', 'dr.smith@test.ke', 'DocSecret123');

        // Link doctor to an encounter so hard-delete triggers FK protection
        $patient = Patient::create([
            'patient_number' => 'PT-2026-9001',
            'name' => 'Jane Patient',
            'gender' => 'Female',
            'phone' => '+254700000000',
        ]);
        Encounter::create([
            'patient_id' => $patient->id,
            'encounter_number' => 'ENC-2026-90001',
            'type' => 'OPD',
            'status' => 'waiting_doctor',
            'assigned_doctor_id' => $doctor->id,
        ]);

        // Attempting permanent delete gracefully redirects with error (NO 500 FK crash!)
        $this->actingAs($admin)->delete(route('employees.delete', $doctor->id), [
            'admin_password' => 'AdminSecret123',
        ])->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $doctor->id]);

        // Deactivate doctor cleanly
        $this->actingAs($admin)->post(route('employees.deactivate', $doctor->id), [
            'admin_password' => 'AdminSecret123',
            'deactivation_reason' => 'End of locum contract',
        ])->assertRedirect(route('employees.index'))
            ->assertSessionHas('message');

        $this->assertFalse($doctor->fresh()->isActive());
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'staff.deactivated', 'target_id' => $doctor->id]);

        // Deactivated doctor cannot sign in
        auth()->logout();
        $this->post('/login', [
            'email' => 'dr.smith@test.ke',
            'password' => 'DocSecret123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Already-authenticated deactivated user is logged out by EnsureAccountIsActive middleware
        $this->actingAs($doctor->fresh())->get('/home')->assertRedirect(route('login'));

        // Reactivate doctor
        $this->actingAs($admin)->post(route('employees.reactivate', $doctor->id), [
            'admin_password' => 'AdminSecret123',
        ])->assertRedirect(route('employees.index'));
        $this->assertTrue($doctor->fresh()->isActive());
    }

    public function test_admin_cannot_deactivate_or_demote_self(): void
    {
        $admin = $this->makeUser('admin', 'sole@test.ke', 'AdminSecret123');

        $this->actingAs($admin)->post(route('employees.deactivate', $admin->id), [
            'admin_password' => 'AdminSecret123',
        ])->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->isActive());

        $this->actingAs($admin)->post(route('employees.update', $admin->id), [
            'admin_password' => 'AdminSecret123',
            'name' => $admin->name,
            'email' => $admin->email,
            'usertype' => 'doctor',
        ])->assertSessionHasErrors('usertype');
        $this->assertEquals('admin', $admin->fresh()->usertype);
    }

    public function test_service_catalogue_crud_security_center_and_csv_exports(): void
    {
        $admin = $this->makeUser('admin', 'boss@test.ke', 'AdminSecret123');

        // Create service
        $this->actingAs($admin)->post(route('admin.services.store'), [
            'code' => 'SRV-PED-001',
            'name' => 'Pediatric Consultation',
            'category' => 'Consultation',
            'department' => 'OPD',
            'unit_price' => 1200,
            'cost_price' => 0,
        ])->assertRedirect();

        $svc = ServiceCatalogue::where('code', 'SRV-PED-001')->firstOrFail();

        // Update price
        $this->actingAs($admin)->put(route('admin.services.update', $svc->id), [
            'name' => 'Pediatric Specialist Review',
            'category' => 'Consultation',
            'department' => 'OPD',
            'unit_price' => 1500,
            'cost_price' => 0,
        ])->assertRedirect();
        $this->assertEquals(1500.00, (float) $svc->fresh()->unit_price);

        // Toggle active status
        $this->actingAs($admin)->post(route('admin.services.toggle', $svc->id))->assertRedirect();
        $this->assertFalse($svc->fresh()->is_active);

        // Pages render cleanly
        $this->actingAs($admin)->get(route('admin.services.index'))->assertOk()->assertSee('SRV-PED-001');
        $this->actingAs($admin)->get(route('admin.security.index'))->assertOk()->assertSee('catalogue.price_changed');
        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk()->assertSee('Safe CSV Data Exports');

        // CSV Export succeeds & logs audit entry
        $this->actingAs($admin)->get(route('admin.reports.export', 'staff'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->assertTrue(AdminAuditLog::where('action', 'report.exported')->exists());
    }
}

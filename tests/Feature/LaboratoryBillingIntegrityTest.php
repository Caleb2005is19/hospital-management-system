<?php

namespace Tests\Feature;

use App\Models\Bed;
use App\Models\Encounter;
use App\Models\FinancialAdjustment;
use App\Models\Hospital;
use App\Models\LabOrder;
use App\Models\LabOrderEvent;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\PatientCharge;
use App\Models\User;
use App\Models\Ward;
use App\Services\LabWorkflowService;
use App\Services\RevenueProtectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaboratoryBillingIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email, ?int $hospitalId = null): User
    {
        $user = new User();
        $user->name = ucfirst(str_replace('_', ' ', $role));
        $user->email = $email;
        $user->password = 'password';
        $user->usertype = $role;
        $user->hospital_id = $hospitalId ?? Hospital::defaultId();
        $user->is_active = true;
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }

    private function seedPatientEncounter(): array
    {
        $hospitalId = Hospital::defaultId();
        $patient = Patient::create([
            'hospital_id' => $hospitalId,
            'patient_number' => 'PT-TEST-001',
            'name' => 'Amina Hassan',
            'gender' => 'Female',
            'phone' => '+254711111111',
        ]);

        $encounter = Encounter::create([
            'hospital_id' => $hospitalId,
            'patient_id' => $patient->id,
            'encounter_number' => 'ENC-TEST-0001',
            'type' => 'OPD',
            'status' => 'in_consultation',
        ]);

        $test = LabTest::create([
            'hospital_id' => $hospitalId,
            'name' => 'Full Blood Count',
            'code' => 'LAB-FBC-T',
            'category' => 'Hematology',
            'price' => 850.00,
            'sample_type' => 'Whole Blood',
            'reference_range' => '12-16',
            'unit' => 'g/dL',
            'is_active' => true,
        ]);

        return [$patient, $encounter, $test];
    }

    public function test_lab_order_creates_unique_linked_charge_and_prevents_duplicates(): void
    {
        $doctor = $this->makeUser('doctor', 'doc@lab.test');
        [$patient, $encounter, $test] = $this->seedPatientEncounter();

        // First submission with idempotency key
        $this->actingAs($doctor)->post(route('lab.order', $encounter->id), [
            'lab_test_ids' => [$test->id],
            'priority' => 'urgent',
            'clinical_indication' => 'Suspected anemia',
            'idempotency_key' => 'idem-abc-123',
        ])->assertRedirect();

        // Duplicate double-click / retry with same idempotency key
        $this->actingAs($doctor)->post(route('lab.order', $encounter->id), [
            'lab_test_ids' => [$test->id],
            'priority' => 'urgent',
            'idempotency_key' => 'idem-abc-123',
        ])->assertRedirect();

        $this->assertEquals(1, LabOrder::count());
        $this->assertEquals(1, PatientCharge::count());

        $order = LabOrder::firstOrFail();
        $charge = PatientCharge::firstOrFail();

        $this->assertEquals($charge->id, $order->patient_charge_id);
        $this->assertEquals($order->id, $charge->lab_order_id);
        $this->assertEquals($patient->id, $charge->patient_id);
        $this->assertEquals($encounter->id, $charge->encounter_id);
        $this->assertEquals(850.00, (float) $charge->total_price);

        // Repeated direct service call still never duplicates charge
        app(LabWorkflowService::class)->ensureChargeForOrder($order, $doctor);
        $this->assertEquals(1, PatientCharge::count());

        // Catalogue price change does NOT mutate historical charge
        $test->update(['price' => 1200.00]);
        $this->assertEquals(850.00, (float) $charge->fresh()->unit_price);
        $this->assertEquals(850.00, (float) $encounter->fresh()->invoice->total_amount);

        // Revenue reconciliation reports CLEARED with 0 unmatched lab orders
        $audit = RevenueProtectionService::runLeakageAudit();
        $this->assertEquals('CLEARED', $audit['lab']['status']);
        $this->assertEquals(0, $audit['lab']['unmatched']);
    }

    public function test_lab_workflow_validation_permissions_flagging_and_amendment_audit(): void
    {
        $doctor = $this->makeUser('doctor', 'doc2@lab.test');
        $tech = $this->makeUser('lab_tech', 'tech@lab.test');
        $manager = $this->makeUser('lab_manager', 'mgr@lab.test');
        [, $encounter, $test] = $this->seedPatientEncounter();

        $this->actingAs($doctor)->post(route('lab.order', $encounter->id), [
            'lab_test_ids' => [$test->id],
        ])->assertRedirect();

        $order = LabOrder::firstOrFail();

        // Tech progresses: collect -> receive -> process -> enter numeric result (critical value!)
        $this->actingAs($tech)->put(route('lab.update', $order->id), ['status' => 'sample_collected'])->assertRedirect();
        $this->actingAs($tech)->put(route('lab.update', $order->id), ['status' => 'sample_received'])->assertRedirect();
        $this->actingAs($tech)->put(route('lab.update', $order->id), ['status' => 'processing'])->assertRedirect();
        $this->actingAs($tech)->put(route('lab.update', $order->id), [
            'status' => 'result_entered',
            'result_type' => 'numeric',
            'result_value' => '6.5',
            'result' => '6.5',
        ])->assertRedirect();

        $order->refresh();
        $this->assertEquals('result_entered', $order->status);
        $this->assertEquals('critical', $order->flag);

        // Lab tech CANNOT validate/release directly
        $this->actingAs($tech)->put(route('lab.update', $order->id), ['status' => 'released'])
            ->assertSessionHas('error');
        $this->assertEquals('result_entered', $order->fresh()->status);

        // Lab tech CANNOT create catalogue tests
        $this->actingAs($tech)->post(route('lab.tests.store'), [
            'code' => 'LAB-UNAUTH',
            'name' => 'Unauthorized',
            'category' => 'General',
            'price' => 100,
        ])->assertForbidden();

        // Lab manager validates & releases
        $this->actingAs($manager)->put(route('lab.update', $order->id), ['status' => 'released'])
            ->assertRedirect();
        $this->assertEquals('released', $order->fresh()->status);
        $this->assertEquals($manager->id, $order->fresh()->released_by);
        $this->assertEquals('waiting_doctor', $encounter->fresh()->status);

        // Manager amends released result -> amendment_count increments and event logged
        $this->actingAs($manager)->put(route('lab.update', $order->id), [
            'status' => 'result_entered',
            'result_type' => 'numeric',
            'result_value' => '13.2',
            'result' => '13.2',
            'remarks' => 'Corrected dilution factor',
        ])->assertRedirect();

        $this->assertEquals(1, $order->fresh()->amendment_count);
        $this->assertEquals('normal', $order->fresh()->flag);
        $this->assertTrue(LabOrderEvent::where('lab_order_id', $order->id)->where('event_type', 'result_amended')->exists());
    }

    public function test_cancellation_reverses_unpaid_charge_and_paid_cancellation_requests_refund(): void
    {
        $manager = $this->makeUser('lab_manager', 'mgr2@lab.test');
        $cashier = $this->makeUser('cashier', 'cashier@lab.test');
        [, $encounter, $test] = $this->seedPatientEncounter();

        // Case 1: Unpaid order cancelled -> charge reversed (not deleted), invoice updated to 0
        $this->actingAs($manager)->post(route('lab.order', $encounter->id), [
            'lab_test_ids' => [$test->id],
        ])->assertRedirect();
        $order1 = LabOrder::firstOrFail();

        $this->actingAs($manager)->put(route('lab.update', $order1->id), [
            'status' => 'cancelled',
            'cancellation_reason' => 'Ordered in duplicate by clinician',
        ])->assertRedirect();

        $this->assertEquals('cancelled', $order1->fresh()->status);
        $this->assertEquals('reversed', $order1->fresh()->charge->status);
        $this->assertEquals('reversed', $order1->fresh()->billing_status);
        $this->assertEquals(0.00, (float) $encounter->fresh()->invoice->total_amount);

        // Case 2: Paid order cancelled -> creates pending FinancialAdjustment refund request
        $this->actingAs($manager)->post(route('lab.order', $encounter->id), [
            'lab_test_ids' => [$test->id],
        ])->assertRedirect();
        $order2 = LabOrder::latest('id')->firstOrFail();
        $invoice = $encounter->fresh()->invoice;

        $this->actingAs($cashier)->post(route('billing.session.start'), ['opening_float' => 500]);
        $this->actingAs($cashier)->post(route('billing.payment', $invoice->id), [
            'amount' => 850,
            'payment_method' => 'Cash',
        ])->assertRedirect();

        $this->assertEquals('paid', $order2->fresh()->billing_status);

        $this->actingAs($manager)->put(route('lab.update', $order2->id), [
            'status' => 'cancelled',
            'cancellation_reason' => 'Patient withdrew consent before processing',
        ])->assertRedirect();

        $this->assertEquals('refund_pending', $order2->fresh()->billing_status);
        $this->assertTrue(FinancialAdjustment::where('type', 'refund')->where('approval_status', 'pending')->exists());
    }

    public function test_inpatient_lab_request_links_to_unified_order_and_billing(): void
    {
        $nurse = $this->makeUser('nurse', 'nurse@ipd.test');
        [$patient, , $test] = $this->seedPatientEncounter();
        $ward = Ward::create(['name' => 'Medical Ward', 'type' => 'General', 'daily_rate' => 2000, 'capacity' => 2, 'status' => 'active']);
        $bed = Bed::create(['ward_id' => $ward->id, 'bed_number' => 'MED-01', 'status' => 'available']);

        $this->actingAs($nurse)->post(route('wards.admit'), [
            'patient_id' => $patient->id,
            'bed_id' => $bed->id,
        ])->assertRedirect();

        $admission = $bed->fresh()->currentAdmission;

        $this->actingAs($nurse)->post(route('wards.labs.store', $admission->id), [
            'test_name' => $test->name,
            'priority' => 'stat',
            'clinical_notes' => 'Rule out severe anemia',
        ])->assertRedirect();

        $this->assertEquals(1, LabOrder::where('admission_id', $admission->id)->count());
        $this->assertEquals(1, PatientCharge::where('admission_id', $admission->id)->count());
    }
}

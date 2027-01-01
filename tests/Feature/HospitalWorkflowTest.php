<?php

namespace Tests\Feature;

use App\Models\Bed;
use App\Models\Encounter;
use App\Models\Inventory;
use App\Models\LabOrder;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\ServiceCatalogue;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HospitalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email): User
    {
        $user = new User();
        $user->name = ucfirst($role) . ' Tester';
        $user->email = $email;
        $user->password = 'password';
        $user->usertype = $role;
        $user->hospital_id = \App\Models\Hospital::defaultId();
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }

    public function test_role_based_home_routing_and_access_control(): void
    {
        $this->actingAs($this->makeUser('admin', 'admin@test.ke'))
            ->get('/home')->assertOk()->assertSee('Hospital Operations Command Center');

        $this->actingAs($this->makeUser('doctor', 'doc@test.ke'))
            ->get('/home')->assertRedirect(route('doctor.queue'));

        $this->actingAs($this->makeUser('nurse', 'nurse@test.ke'))
            ->get('/home')->assertRedirect(route('triage.index'));

        $this->actingAs($this->makeUser('lab_tech', 'lab@test.ke'))
            ->get('/home')->assertRedirect(route('lab.index'));

        $this->actingAs($this->makeUser('pharmacist', 'pharm@test.ke'))
            ->get('/home')->assertRedirect(route('pharmacy.index'));

        $this->actingAs($this->makeUser('cashier', 'cashier@test.ke'))
            ->get('/home')->assertRedirect(route('billing.index'));

        $this->actingAs($this->makeUser('receptionist', 'rec@test.ke'))
            ->get('/home')->assertRedirect(route('patients.index'));

        $patient = $this->makeUser('patient', 'pat@test.ke');
        $this->actingAs($patient)->get('/home')->assertOk()->assertSee('Book an Appointment');
        $this->actingAs($patient)->get('/patients')->assertForbidden();
        $this->actingAs($patient)->get('/billing')->assertForbidden();
        $this->actingAs($patient)->get('/revenue-control')->assertForbidden();
        $this->actingAs($patient)->get('/employees')->assertForbidden();
    }

    public function test_end_to_end_clinical_to_billing_and_ward_workflow(): void
    {
        $admin = $this->makeUser('admin', 'admin@hosp.ke');

        ServiceCatalogue::create([
            'code' => 'SRV-CONS-001',
            'name' => 'General Outpatient Consultation (OPD)',
            'category' => 'Consultation',
            'department' => 'OPD',
            'unit_price' => 500,
            'cost_price' => 0,
            'is_active' => true,
        ]);

        $test = LabTest::create([
            'name' => 'Malaria RDT',
            'code' => 'LAB-MRDT',
            'price' => 300,
            'sample_type' => 'Blood',
        ]);

        $drug = Inventory::create([
            'item_name' => 'Paracetamol 500mg',
            'category' => 'Analgesic',
            'dosage_form' => 'Tablet',
            'stock_quantity' => 50,
            'unit_price' => 10,
        ]);

        $ward = Ward::create(['name' => 'General Ward', 'type' => 'General', 'daily_rate' => 1500, 'capacity' => 2, 'status' => 'active']);
        $bed = Bed::create(['ward_id' => $ward->id, 'bed_number' => 'GEN-01', 'status' => 'available']);

        // 1. Reception registers patient
        $this->actingAs($admin)->post(route('patients.store'), [
            'name' => 'John Mwangi',
            'gender' => 'Male',
            'phone' => '+254712345678',
            'encounter_type' => 'OPD',
        ])->assertRedirect(route('patients.index'));

        $patient = Patient::firstOrFail();
        $encounter = Encounter::firstOrFail();
        $this->assertEquals('waiting_triage', $encounter->status);

        // 2. Nurse submits triage
        $this->actingAs($admin)->post(route('triage.store', $encounter->id), [
            'bp' => '120/80',
            'temp' => 37.8,
            'pulse' => 82,
            'spo2' => 98,
            'priority' => 'Urgent',
            'chief_complaint' => 'Fever and headache for 2 days',
        ])->assertRedirect(route('triage.index'));

        $this->assertEquals('waiting_doctor', $encounter->fresh()->status);

        // 3. Doctor consults, orders lab, prescribes medication
        $this->actingAs($admin)->get(route('doctor.consult', $encounter->id))->assertOk()->assertSee('John Mwangi');

        $this->actingAs($admin)->post(route('lab.order', $encounter->id), [
            'lab_test_ids' => [$test->id],
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('doctor.store', $encounter->id), [
            'history_presenting_illness' => 'Acute fever with malaise',
            'diagnosis' => 'Suspected Malaria',
            'next_action' => 'waiting_lab',
        ])->assertRedirect(route('doctor.queue', ['tab' => 'investigations']));

        // 3b. Doctor sees patient in Awaiting Investigations tab with Continue Consultation link
        $this->actingAs($admin)->get(route('doctor.queue', ['tab' => 'investigations']))
            ->assertOk()
            ->assertSee('Awaiting Investigations')
            ->assertSee('John Mwangi')
            ->assertSee('Malaria RDT')
            ->assertSee('Continue Consultation');

        // 3c. OPD rule: Doctor cannot bypass Pharmacy directly to discharged
        $this->actingAs($admin)->post(route('doctor.store', $encounter->id), [
            'history_presenting_illness' => 'Acute fever with malaise',
            'diagnosis' => 'Suspected Malaria',
            'next_action' => 'discharged',
        ])->assertSessionHasErrors('next_action');

        // 4. Lab progresses order through proper stages and releases result
        $order = LabOrder::firstOrFail();
        $this->actingAs($admin)->put(route('lab.update', $order->id), ['status' => 'sample_collected'])->assertRedirect();
        $this->actingAs($admin)->put(route('lab.update', $order->id), ['status' => 'processing'])->assertRedirect();
        $this->actingAs($admin)->put(route('lab.update', $order->id), [
            'status' => 'result_entered',
            'result' => 'Negative',
        ])->assertRedirect();
        $this->actingAs($admin)->put(route('lab.update', $order->id), ['status' => 'released'])->assertRedirect();
        $this->assertEquals('released', $order->fresh()->status);
        $this->assertEquals('waiting_doctor', $encounter->fresh()->status);
        $this->actingAs($admin)->get(route('lab.print', $encounter->id))->assertOk()->assertSee('Malaria RDT');

        // 4b. Doctor can view completed lab result directly from Awaiting Investigations tab
        $this->actingAs($admin)->get(route('doctor.queue', ['tab' => 'investigations']))
            ->assertOk()
            ->assertSee('Negative')
            ->assertSee('All Results Ready');

        // 5. Doctor prescribes & Pharmacy dispenses -> status transitions to waiting_billing
        $this->actingAs($admin)->post(route('pharmacy.prescription.store', $encounter->id), [
            'inventory_id' => $drug->id,
            'dosage' => '500mg',
            'frequency' => 'TDS',
            'duration' => '3 days',
            'quantity_prescribed' => 9,
        ])->assertRedirect();

        $rx = Prescription::firstOrFail();
        $this->actingAs($admin)->post(route('pharmacy.dispense', $rx->id))->assertRedirect(route('pharmacy.index'));
        $this->assertEquals('waiting_billing', $encounter->fresh()->status);
        $this->actingAs($admin)->get(route('pharmacy.print', $encounter->id))->assertOk()->assertSee('Paracetamol 500mg');

        // 6. Cashier opens session, checks out invoice (500 consult + 300 lab + 90 pharmacy = 890)
        $this->actingAs($admin)->post(route('billing.session.start'), ['opening_float' => 1000])
            ->assertRedirect(route('billing.index'));

        $this->actingAs($admin)->get(route('billing.show', $encounter->id))->assertOk()->assertSee('John Mwangi');

        $invoice = $encounter->fresh()->invoice;
        $this->assertNotNull($invoice);
        $this->assertEquals(890.00, (float) $invoice->total_amount);

        $this->actingAs($admin)->post(route('billing.payment', $invoice->id), [
            'amount' => 890,
            'payment_method' => 'M-PESA',
            'reference_number' => 'QKH82910XZ',
        ])->assertRedirect(route('billing.show', $encounter->id));

        $this->assertEquals('paid', $invoice->fresh()->status);
        $this->assertEquals('discharged', $encounter->fresh()->status);

        // 7. Revenue Control reports CLEARED for lab
        $this->actingAs($admin)->get(route('revenue.index'))
            ->assertOk()
            ->assertSee('CLEARED');

        // 8. EHR Records & History
        $this->actingAs($admin)->get(route('ehr.index'))->assertOk()->assertSee('John Mwangi');
        $this->actingAs($admin)->get(route('patients.history', $patient->id))
            ->assertOk()
            ->assertSee('Suspected Malaria')
            ->assertSee('Malaria RDT')
            ->assertSee('Paracetamol 500mg');

        // 9. Wards, Inpatient Chart (with Labs tab), Handover
        $this->actingAs($admin)->post(route('wards.admit'), [
            'patient_id' => $patient->id,
            'bed_id' => $bed->id,
            'admission_reason' => 'Observation',
        ])->assertRedirect();

        $this->actingAs($admin)->get(route('wards.index'))->assertOk()->assertSee('John Mwangi');
        $this->actingAs($admin)->get(route('wards.handover'))->assertOk()->assertSee('John Mwangi');
        $admission = $bed->fresh()->currentAdmission;

        // Bedside observations (triggers NEWS2 EWS calculation)
        $this->actingAs($admin)->post(route('wards.vitals.store', $admission->id), [
            'temperature' => 38.6,
            'systolic_bp' => 98,
            'diastolic_bp' => 64,
            'pulse_rate' => 116,
            'respiratory_rate' => 24,
            'spo2' => 92,
            'pain_score' => 4,
            'nurse_notes' => 'Febrile and tachycardic, escalated to MO',
        ])->assertRedirect();

        // Chart medication, sign given, then discontinue
        $this->actingAs($admin)->post(route('wards.medications.store', $admission->id), [
            'drug_name' => 'Ceftriaxone 1g',
            'dosage' => '1g',
            'route' => 'IV',
            'frequency' => 'OD',
        ])->assertRedirect();
        $ipMed = \App\Models\InpatientMedication::firstOrFail();
        $this->actingAs($admin)->post(route('wards.meds.administer', $ipMed->id), [
            'status' => 'given',
        ])->assertRedirect();
        $this->actingAs($admin)->post(route('wards.meds.discontinue', $ipMed->id))->assertRedirect();
        $this->assertEquals('discontinued', $ipMed->fresh()->status);

        // Bedside lab request & result update
        $this->actingAs($admin)->post(route('wards.labs.store', $admission->id), [
            'test_name' => 'Blood Culture',
            'priority' => 'stat',
        ])->assertRedirect();
        $ipLab = \App\Models\InpatientLabRequest::firstOrFail();
        $this->actingAs($admin)->post(route('wards.labs.update', $ipLab->id), [
            'status' => 'completed',
            'results' => 'No growth at 48h',
        ])->assertRedirect();
        $this->assertEquals('completed', $ipLab->fresh()->status);

        // Admin dashboard displays real escalation alert
        $this->actingAs($admin)->get('/home')->assertOk()->assertSee('Clinical Escalation Alert');

        // Chart renders cleanly with EWS, lab, and bed history
        $this->actingAs($admin)->get(route('wards.chart', $admission->id))
            ->assertOk()
            ->assertSee('Order Bedside Lab Investigation')
            ->assertSee('Bed Movement');

        // Discharge sends bed to cleaning, then mark Clean & Ready
        $this->actingAs($admin)->post(route('wards.discharge', $admission->id), [
            'discharge_notes' => 'Stable, discharged home',
            'send_to_cleaning' => 1,
        ])->assertRedirect(route('wards.index'));
        $this->assertEquals('cleaning', $bed->fresh()->status);

        $this->actingAs($admin)->post(route('wards.beds.status', $bed->id), [
            'status' => 'available',
        ])->assertRedirect();
        $this->assertEquals('available', $bed->fresh()->status);
    }
}

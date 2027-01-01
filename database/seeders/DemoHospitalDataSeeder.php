<?php

namespace Database\Seeders;

use App\Models\AdminAuditLog;
use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Bed;
use App\Models\BedCleaningLog;
use App\Models\BedMovement;
use App\Models\CashierSession;
use App\Models\Consultation;
use App\Models\Encounter;
use App\Models\FinancialAdjustment;
use App\Models\InpatientLabRequest;
use App\Models\InpatientMedication;
use App\Models\InpatientVital;
use App\Models\Inventory;
use App\Models\InventoryLog;
use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\LabTest;
use App\Models\MedicationAdministration;
use App\Models\NursingAssessment;
use App\Models\Patient;
use App\Models\PatientCharge;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\Receipt;
use App\Models\ServiceCatalogue;
use App\Models\Triage;
use App\Models\User;
use App\Models\Ward;
use App\Models\WardRoundNote;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoHospitalDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Ensure full staff team + demo patient portal user
        $extraUsers = [
            ['name' => 'Brian Kipchoge', 'email' => 'reception@lifecare.ke', 'usertype' => 'receptionist', 'department' => 'Reception', 'phone' => '+254 700 100 007'],
            ['name' => 'Dr. Peter Kamau', 'email' => 'dr.kamau@lifecare.ke', 'usertype' => 'doctor', 'department' => 'Surgery & ICU', 'phone' => '+254 700 100 008', 'room' => 'Room 201'],
            ['name' => 'Nurse Esther Mwende', 'email' => 'nurse.mwende@lifecare.ke', 'usertype' => 'nurse', 'department' => 'ICU & Maternity', 'phone' => '+254 700 100 009'],
            ['name' => 'Mary Akinyi', 'email' => 'patient@lifecare.ke', 'usertype' => 'patient', 'department' => null, 'phone' => '+254 722 334 455'],
        ];

        foreach ($extraUsers as $member) {
            $u = User::firstOrNew(['email' => $member['email']]);
            if (! $u->exists) {
                $u->name = $member['name'];
                $u->usertype = $member['usertype'];
                $u->department = $member['department'];
                $u->phone = $member['phone'];
                $u->room = $member['room'] ?? null;
                $u->is_active = true;
                $u->email_verified_at = now();
                $u->password = Hash::make('password');
                $u->save();
            }
        }

        $admin = User::where('usertype', 'admin')->first();
        $doctor = User::where('email', 'doctor@lifecare.ke')->first() ?? User::where('usertype', 'doctor')->first() ?? $admin;
        $doctor2 = User::where('email', 'dr.kamau@lifecare.ke')->first() ?? $doctor;
        $nurse = User::where('email', 'nurse@lifecare.ke')->first() ?? User::where('usertype', 'nurse')->first() ?? $admin;
        $nurse2 = User::where('email', 'nurse.mwende@lifecare.ke')->first() ?? $nurse;
        $labTech = User::where('usertype', 'lab_tech')->first() ?? $admin;
        $pharmacist = User::where('usertype', 'pharmacist')->first() ?? $admin;
        $cashier = User::where('usertype', 'cashier')->first() ?? $admin;
        $patientUser = User::where('email', 'patient@lifecare.ke')->first();

        // 2. Ensure core pharmacy inventory + realistic low-stock alerts
        $extraMeds = [
            ['item_name' => 'ORS (Oral Rehydration Salts) Sachet', 'category' => 'Electrolyte', 'dosage_form' => 'Sachet', 'stock_quantity' => 320, 'unit_price' => 25.00],
            ['item_name' => 'Amoxicillin 125mg/5ml Syrup', 'category' => 'Antibiotic', 'dosage_form' => 'Syrup', 'stock_quantity' => 65, 'unit_price' => 180.00],
            ['item_name' => 'Hydrocortisone 100mg IV Vial', 'category' => 'Corticosteroid', 'dosage_form' => 'Vial', 'stock_quantity' => 20, 'unit_price' => 220.00],
            ['item_name' => 'Insulin Glargine 100IU/ml Pen', 'category' => 'Antidiabetic', 'dosage_form' => 'Injection', 'stock_quantity' => 14, 'unit_price' => 1450.00],
        ];

        foreach ($extraMeds as $m) {
            Inventory::firstOrCreate(['item_name' => $m['item_name']], $m);
        }

        // Create realistic low-stock alerts (<= 30 units) so alerts look genuine
        Inventory::where('item_name', 'Salbutamol 100mcg Inhaler')->update(['stock_quantity' => 12]);
        Inventory::where('item_name', 'Artesunate 60mg Injection')->update(['stock_quantity' => 18]);
        Inventory::where('item_name', 'Ceftriaxone 1g Powder for Injection')->update(['stock_quantity' => 22]);

        $paracetamol = Inventory::where('item_name', 'like', 'Paracetamol%')->first() ?? Inventory::first();
        $amox = Inventory::where('item_name', 'like', 'Amoxicillin 500mg%')->first() ?? $paracetamol;
        $al = Inventory::where('item_name', 'like', 'Artemether%')->first() ?? $paracetamol;
        $ibuprofen = Inventory::where('item_name', 'like', 'Ibuprofen%')->first() ?? $paracetamol;
        $omeprazole = Inventory::where('item_name', 'like', 'Omeprazole%')->first() ?? $paracetamol;
        $cetirizine = Inventory::where('item_name', 'like', 'Cetirizine%')->first() ?? $paracetamol;
        $amlodipine = Inventory::where('item_name', 'like', 'Amlodipine%')->first() ?? $paracetamol;
        $metformin = Inventory::where('item_name', 'like', 'Metformin%')->first() ?? $paracetamol;
        $cipro = Inventory::where('item_name', 'like', 'Ciprofloxacin%')->first() ?? $paracetamol;
        $ceftriaxone = Inventory::where('item_name', 'like', 'Ceftriaxone%')->first() ?? $paracetamol;

        $labCbc = LabTest::where('code', 'LAB-CBC')->first() ?? LabTest::first();
        $labMalaria = LabTest::where('code', 'LAB-MRDT')->first() ?? $labCbc;
        $labUrine = LabTest::where('code', 'LAB-URIN')->first() ?? $labCbc;
        $labRbs = LabTest::where('code', 'LAB-RBS')->first() ?? $labCbc;
        $labRft = LabTest::where('code', 'LAB-RFT')->first() ?? $labCbc;
        $labLft = LabTest::where('code', 'LAB-LFT')->first() ?? $labCbc;
        $labTyph = LabTest::where('code', 'LAB-TYPH')->first() ?? $labCbc;
        $labHba1c = LabTest::where('code', 'LAB-HBA1C')->first() ?? $labCbc;

        $consultSrv = ServiceCatalogue::where('code', 'SRV-CONS-001')->first();

        // 3. Seed 16 realistic patients
        $patientsData = [
            ['patient_number' => 'PT-2026-0101', 'national_id' => '29481022', 'name' => 'Samuel Ochieng', 'gender' => 'Male', 'dob' => '1986-04-12', 'phone' => '+254712101101', 'address' => 'Kilimani, Nairobi', 'next_of_kin_name' => 'Beatrice Ochieng', 'next_of_kin_phone' => '+254712101900', 'allergies' => 'Penicillin'],
            ['patient_number' => 'PT-2026-0102', 'national_id' => '31884210', 'name' => 'Wanjiru Muthoni', 'gender' => 'Female', 'dob' => '1992-09-25', 'phone' => '+254722102102', 'address' => 'Westlands, Nairobi', 'next_of_kin_name' => 'Joseph Muthoni', 'next_of_kin_phone' => '+254722102900', 'allergies' => null],
            ['patient_number' => 'PT-2026-0103', 'national_id' => '24109844', 'name' => 'Hassan Abdi Mohamed', 'gender' => 'Male', 'dob' => '1974-01-30', 'phone' => '+254733103103', 'address' => 'Eastleigh, Nairobi', 'next_of_kin_name' => 'Amina Hassan', 'next_of_kin_phone' => '+254733103900', 'allergies' => 'Sulfa drugs'],
            ['patient_number' => 'PT-2026-0104', 'national_id' => '36442018', 'name' => 'Mercy Chebet Rotich', 'gender' => 'Female', 'dob' => '1998-06-15', 'phone' => '+254714104104', 'address' => 'South B, Nairobi', 'next_of_kin_name' => 'Daniel Rotich', 'next_of_kin_phone' => '+254714104900', 'allergies' => null],
            ['patient_number' => 'PT-2026-0105', 'national_id' => '20394811', 'name' => 'George Kariuki Njoroge', 'gender' => 'Male', 'dob' => '1961-11-08', 'phone' => '+254720105105', 'address' => 'Karen, Nairobi', 'next_of_kin_name' => 'Lucy Kariuki', 'next_of_kin_phone' => '+254720105900', 'allergies' => 'NSAIDs / Ibuprofen'],
            ['patient_number' => 'PT-2026-0106', 'national_id' => '35109283', 'name' => 'Faith Wambui Maina', 'gender' => 'Female', 'dob' => '1995-03-19', 'phone' => '+254701106106', 'address' => 'Roysambu, Nairobi', 'next_of_kin_name' => 'James Maina', 'next_of_kin_phone' => '+254701106900', 'allergies' => null],
            ['patient_number' => 'PT-2026-0107', 'national_id' => '28475619', 'name' => 'Kevin Otieno Onyango', 'gender' => 'Male', 'dob' => '1989-07-04', 'phone' => '+254711107107', 'address' => 'Langata, Nairobi', 'next_of_kin_name' => 'Rose Onyango', 'next_of_kin_phone' => '+254711107900', 'allergies' => null],
            ['patient_number' => 'PT-2026-0108', 'national_id' => '39012845', 'name' => 'Lilian Nekesa Wekesa', 'gender' => 'Female', 'dob' => '2001-12-11', 'phone' => '+254724108108', 'address' => 'Kasarani, Nairobi', 'next_of_kin_name' => 'Peter Wekesa', 'next_of_kin_phone' => '+254724108900', 'allergies' => 'Aspirin'],
            ['patient_number' => 'PT-2026-0109', 'national_id' => '18472910', 'name' => 'Esther Nyambura Kamau', 'gender' => 'Female', 'dob' => '1958-05-22', 'phone' => '+254722109109', 'address' => 'Lavington, Nairobi', 'next_of_kin_name' => 'David Kamau', 'next_of_kin_phone' => '+254722109900', 'allergies' => null],
            ['patient_number' => 'PT-2026-0110', 'national_id' => null, 'name' => 'Baby Ian Baraka', 'gender' => 'Male', 'dob' => '2022-08-14', 'phone' => '+254715110110', 'address' => 'Embakasi, Nairobi', 'next_of_kin_name' => 'Grace Baraka (Mother)', 'next_of_kin_phone' => '+254715110110', 'allergies' => null],
            ['patient_number' => 'PT-2026-0111', 'national_id' => '30918273', 'name' => 'Dennis Kiplangat Bett', 'gender' => 'Male', 'dob' => '1991-02-28', 'phone' => '+254728111111', 'address' => 'Syokimau, Machakos', 'next_of_kin_name' => 'Sharon Bett', 'next_of_kin_phone' => '+254728111900', 'allergies' => null],
            ['patient_number' => 'PT-2026-0112', 'national_id' => '27381920', 'name' => 'Beatrice Syombua Mutua', 'gender' => 'Female', 'dob' => '1984-10-03', 'phone' => '+254705112112', 'address' => 'Donholm, Nairobi', 'next_of_kin_name' => 'Patrick Mutua', 'next_of_kin_phone' => '+254705112900', 'allergies' => 'Latex'],
            ['patient_number' => 'PT-2026-0113', 'national_id' => '34819201', 'name' => 'Victor Omondi Achieng', 'gender' => 'Male', 'dob' => '1996-08-17', 'phone' => '+254719113113', 'address' => 'Buruburu, Nairobi', 'next_of_kin_name' => 'Monica Achieng', 'next_of_kin_phone' => '+254719113900', 'allergies' => null],
            ['patient_number' => 'PT-2026-0114', 'national_id' => '25918204', 'name' => 'Nancy Kemunto Nyaberi', 'gender' => 'Female', 'dob' => '1980-01-09', 'phone' => '+254726114114', 'address' => 'Kileleshwa, Nairobi', 'next_of_kin_name' => 'Robert Nyaberi', 'next_of_kin_phone' => '+254726114900', 'allergies' => null],
            ['patient_number' => 'PT-2026-0115', 'national_id' => '37192834', 'name' => 'Allan Mwangi Karanja', 'gender' => 'Male', 'dob' => '1999-04-21', 'phone' => '+254707115115', 'address' => 'Ruiru, Kiambu', 'next_of_kin_name' => 'Ruth Karanja', 'next_of_kin_phone' => '+254707115900', 'allergies' => null],
            ['patient_number' => 'PT-2026-0116', 'national_id' => '22918374', 'name' => 'Catherine Halima Juma', 'gender' => 'Female', 'dob' => '1970-07-12', 'phone' => '+254731116116', 'address' => 'Ngong Road, Nairobi', 'next_of_kin_name' => 'Musa Juma', 'next_of_kin_phone' => '+254731116900', 'allergies' => 'Codeine'],
        ];

        $patients = [];
        foreach ($patientsData as $pData) {
            $patients[$pData['patient_number']] = Patient::firstOrCreate(
                ['patient_number' => $pData['patient_number']],
                $pData
            );
        }

        // 4. Seed Cashier Sessions
        $closedBalanced = CashierSession::firstOrCreate(
            ['session_number' => 'SESS-20261229-0101'],
            [
                'user_id' => $cashier->id,
                'opening_float' => 5000.00,
                'closing_cash_actual' => 8450.00,
                'expected_cash' => 8450.00,
                'expected_mpesa' => 11200.00,
                'expected_card' => 3500.00,
                'expected_insurance' => 4200.00,
                'variance_cash' => 0.00,
                'status' => 'closed',
                'opened_at' => now()->subDay()->setTime(8, 0),
                'closed_at' => now()->subDay()->setTime(17, 0),
            ]
        );

        $closedShort = CashierSession::firstOrCreate(
            ['session_number' => 'SESS-20261228-0100'],
            [
                'user_id' => $cashier->id,
                'opening_float' => 5000.00,
                'closing_cash_actual' => 6800.00,
                'expected_cash' => 7000.00,
                'expected_mpesa' => 6500.00,
                'expected_card' => 0.00,
                'expected_insurance' => 0.00,
                'variance_cash' => -200.00,
                'variance_reason' => 'Change discrepancy during evening peak shift; logged for review',
                'status' => 'closed',
                'opened_at' => now()->subDays(2)->setTime(8, 0),
                'closed_at' => now()->subDays(2)->setTime(17, 15),
            ]
        );

        $openSession = CashierSession::where('user_id', $cashier->id)->where('status', 'open')->first()
            ?? CashierSession::create([
                'session_number' => 'SESS-20261230-0102',
                'user_id' => $cashier->id,
                'opening_float' => 5000.00,
                'status' => 'open',
                'opened_at' => now()->startOfDay()->addHours(8),
            ]);

        // 5. Encounters across ALL pipeline stages
        $makeEncounter = function (string $encNo, Patient $patient, string $type, string $status, ?int $docId = null, $createdAt = null): Encounter {
            $enc = Encounter::firstOrCreate(
                ['encounter_number' => $encNo],
                [
                    'patient_id' => $patient->id,
                    'type' => $type,
                    'status' => $status,
                    'assigned_doctor_id' => $docId,
                ]
            );
            if ($createdAt && $enc->wasRecentlyCreated) {
                $enc->timestamps = false;
                $enc->created_at = $createdAt;
                $enc->updated_at = $createdAt;
                $enc->save();
            }

            return $enc;
        };

        // 5a. Waiting Triage (3)
        $makeEncounter('ENC-2026-01001', $patients['PT-2026-0113'], 'OPD', 'waiting_triage', null, now()->subMinutes(18));
        $makeEncounter('ENC-2026-01002', $patients['PT-2026-0114'], 'ER', 'waiting_triage', null, now()->subMinutes(9));
        $makeEncounter('ENC-2026-01003', $patients['PT-2026-0115'], 'OPD', 'waiting_triage', null, now()->subMinutes(4));

        // 5b. Waiting Doctor / In Consultation (3)
        $docWait1 = $makeEncounter('ENC-2026-01004', $patients['PT-2026-0107'], 'OPD', 'waiting_doctor', $doctor->id, now()->subMinutes(45));
        Triage::firstOrCreate(['encounter_id' => $docWait1->id], [
            'nurse_id' => $nurse->id, 'bp' => '128/82', 'temp' => 38.2, 'pulse' => 94, 'spo2' => 97, 'weight' => 74, 'height' => 176,
            'priority' => 'Urgent', 'chief_complaint' => 'Persistent fever, chills, and body aches for 3 days',
        ]);

        $docWait2 = $makeEncounter('ENC-2026-01005', $patients['PT-2026-0108'], 'OPD', 'waiting_doctor', $doctor->id, now()->subMinutes(38));
        Triage::firstOrCreate(['encounter_id' => $docWait2->id], [
            'nurse_id' => $nurse->id, 'bp' => '112/70', 'temp' => 36.8, 'pulse' => 78, 'spo2' => 99, 'weight' => 58, 'height' => 164,
            'priority' => 'Standard', 'chief_complaint' => 'Dry cough and sore throat for 5 days',
        ]);

        $docWait3 = $makeEncounter('ENC-2026-01006', $patients['PT-2026-0116'], 'ER', 'in_consultation', $doctor2->id, now()->subMinutes(30));
        Triage::firstOrCreate(['encounter_id' => $docWait3->id], [
            'nurse_id' => $nurse2->id, 'bp' => '164/98', 'temp' => 36.6, 'pulse' => 88, 'spo2' => 96, 'weight' => 81, 'height' => 162,
            'priority' => 'Very Urgent', 'chief_complaint' => 'Severe occipital headache and blurred vision since morning',
        ]);

        // 5c. Waiting Lab (3 encounters with ordered / sample_collected / processing orders)
        $labEnc1 = $makeEncounter('ENC-2026-01007', $patients['PT-2026-0101'], 'OPD', 'waiting_lab', $doctor->id, now()->subHours(2));
        Triage::firstOrCreate(['encounter_id' => $labEnc1->id], [
            'nurse_id' => $nurse->id, 'bp' => '124/78', 'temp' => 38.4, 'pulse' => 98, 'spo2' => 98, 'weight' => 76, 'height' => 178,
            'priority' => 'Urgent', 'chief_complaint' => 'Fever, headache, and loss of appetite',
        ]);
        Consultation::firstOrCreate(['encounter_id' => $labEnc1->id], [
            'doctor_id' => $doctor->id,
            'history_presenting_illness' => '3-day history of intermittent fever, rigors, and mild nausea.',
            'physical_examination' => 'Febrile, mildly dehydrated, chest clear.',
            'diagnosis' => 'Febrile illness — rule out malaria / enteric fever',
            'treatment_plan' => 'Order CBC, Malaria RDT, and Typhoid test.',
        ]);
        LabOrder::firstOrCreate(['encounter_id' => $labEnc1->id, 'lab_test_id' => $labMalaria->id], ['doctor_id' => $doctor->id, 'status' => 'sample_collected']);
        LabOrder::firstOrCreate(['encounter_id' => $labEnc1->id, 'lab_test_id' => $labCbc->id], ['doctor_id' => $doctor->id, 'status' => 'processing', 'technician_id' => $labTech->id]);

        $labEnc2 = $makeEncounter('ENC-2026-01008', $patients['PT-2026-0104'], 'OPD', 'waiting_lab', $doctor->id, now()->subHours(1));
        LabOrder::firstOrCreate(['encounter_id' => $labEnc2->id, 'lab_test_id' => $labUrine->id], ['doctor_id' => $doctor->id, 'status' => 'ordered']);
        LabOrder::firstOrCreate(['encounter_id' => $labEnc2->id, 'lab_test_id' => $labRbs->id], ['doctor_id' => $doctor->id, 'status' => 'ordered']);

        $labEnc3 = $makeEncounter('ENC-2026-01009', $patients['PT-2026-0109'], 'OPD', 'waiting_lab', $doctor2->id, now()->subMinutes(50));
        LabOrder::firstOrCreate(['encounter_id' => $labEnc3->id, 'lab_test_id' => $labHba1c->id], ['doctor_id' => $doctor2->id, 'status' => 'sample_collected']);
        LabOrder::firstOrCreate(['encounter_id' => $labEnc3->id, 'lab_test_id' => $labRft->id], ['doctor_id' => $doctor2->id, 'status' => 'processing', 'technician_id' => $labTech->id]);

        // 5d. Waiting Pharmacy (3 encounters with pending prescriptions)
        $rxEnc1 = $makeEncounter('ENC-2026-01010', $patients['PT-2026-0102'], 'OPD', 'waiting_pharmacy', $doctor->id, now()->subMinutes(55));
        Consultation::firstOrCreate(['encounter_id' => $rxEnc1->id], [
            'doctor_id' => $doctor->id, 'history_presenting_illness' => 'Burning epigastric pain after meals x 2 weeks.',
            'diagnosis' => 'Peptic Ulcer Disease / Gastritis', 'treatment_plan' => 'PPI therapy + dietary advice.',
        ]);
        Prescription::firstOrCreate(['encounter_id' => $rxEnc1->id, 'inventory_id' => $omeprazole->id], [
            'doctor_id' => $doctor->id, 'dosage' => '20mg', 'frequency' => 'OD (before breakfast)', 'duration' => '14 days', 'quantity_prescribed' => 14, 'status' => 'pending',
        ]);
        Prescription::firstOrCreate(['encounter_id' => $rxEnc1->id, 'inventory_id' => $paracetamol->id], [
            'doctor_id' => $doctor->id, 'dosage' => '500mg', 'frequency' => 'TDS PRN', 'duration' => '5 days', 'quantity_prescribed' => 15, 'status' => 'pending',
        ]);

        $rxEnc2 = $makeEncounter('ENC-2026-01011', $patients['PT-2026-0111'], 'OPD', 'waiting_pharmacy', $doctor->id, now()->subMinutes(40));
        Consultation::firstOrCreate(['encounter_id' => $rxEnc2->id], [
            'doctor_id' => $doctor->id, 'history_presenting_illness' => 'Sneezing, itchy eyes, nasal congestion.',
            'diagnosis' => 'Allergic Rhinitis', 'treatment_plan' => 'Oral antihistamine.',
        ]);
        Prescription::firstOrCreate(['encounter_id' => $rxEnc2->id, 'inventory_id' => $cetirizine->id], [
            'doctor_id' => $doctor->id, 'dosage' => '10mg', 'frequency' => 'Nocte', 'duration' => '10 days', 'quantity_prescribed' => 10, 'status' => 'pending',
        ]);

        $rxEnc3 = $makeEncounter('ENC-2026-01012', $patients['PT-2026-0112'], 'OPD', 'waiting_pharmacy', $doctor2->id, now()->subMinutes(25));
        Prescription::firstOrCreate(['encounter_id' => $rxEnc3->id, 'inventory_id' => $cipro->id], [
            'doctor_id' => $doctor2->id, 'dosage' => '500mg', 'frequency' => 'BD', 'duration' => '7 days', 'quantity_prescribed' => 14, 'status' => 'pending',
        ]);

        // 5e. Waiting Billing (2 unpaid / partially paid invoices)
        $billEnc1 = $makeEncounter('ENC-2026-01013', $patients['PT-2026-0106'], 'OPD', 'waiting_billing', $doctor->id, now()->subHours(3));
        PatientCharge::firstOrCreate(['charge_number' => 'CHG-20261230-B101'], [
            'encounter_id' => $billEnc1->id, 'patient_id' => $patients['PT-2026-0106']->id, 'service_catalogue_id' => $consultSrv?->id,
            'description' => 'General Outpatient Consultation (OPD)', 'quantity' => 1, 'unit_price' => 500, 'total_price' => 500, 'status' => 'posted', 'created_by' => $doctor->id,
        ]);
        PatientCharge::firstOrCreate(['charge_number' => 'CHG-20261230-B102'], [
            'encounter_id' => $billEnc1->id, 'patient_id' => $patients['PT-2026-0106']->id,
            'description' => 'Lab: Complete Blood Count (CBC / FBC)', 'quantity' => 1, 'unit_price' => 800, 'total_price' => 800, 'status' => 'posted', 'created_by' => $doctor->id,
        ]);
        PatientCharge::firstOrCreate(['charge_number' => 'CHG-20261230-B103'], [
            'encounter_id' => $billEnc1->id, 'patient_id' => $patients['PT-2026-0106']->id, 'inventory_id' => $amox->id,
            'description' => 'Pharmacy: Amoxicillin 500mg Caps (15 units)', 'quantity' => 15, 'unit_price' => 15, 'total_price' => 225, 'status' => 'posted', 'created_by' => $pharmacist->id,
        ]);
        $unpaidInv = Invoice::firstOrCreate(['encounter_id' => $billEnc1->id], [
            'invoice_number' => 'INV-20261230-1013', 'consultation_fee' => 500, 'lab_total' => 800, 'pharmacy_total' => 225,
            'total_amount' => 1525, 'amount_paid' => 0, 'status' => 'unpaid',
        ]);

        $billEnc2 = $makeEncounter('ENC-2026-01014', $patients['PT-2026-0103'], 'OPD', 'waiting_billing', $doctor2->id, now()->subHours(4));
        PatientCharge::firstOrCreate(['charge_number' => 'CHG-20261230-B201'], [
            'encounter_id' => $billEnc2->id, 'patient_id' => $patients['PT-2026-0103']->id, 'service_catalogue_id' => $consultSrv?->id,
            'description' => 'Specialist Consultation', 'quantity' => 1, 'unit_price' => 1500, 'total_price' => 1500, 'status' => 'posted', 'created_by' => $doctor2->id,
        ]);
        PatientCharge::firstOrCreate(['charge_number' => 'CHG-20261230-B202'], [
            'encounter_id' => $billEnc2->id, 'patient_id' => $patients['PT-2026-0103']->id,
            'description' => 'Lab: Liver Function Tests (LFTs)', 'quantity' => 1, 'unit_price' => 1600, 'total_price' => 1600, 'status' => 'posted', 'created_by' => $doctor2->id,
        ]);
        $partialInv = Invoice::firstOrCreate(['encounter_id' => $billEnc2->id], [
            'invoice_number' => 'INV-20261230-1014', 'consultation_fee' => 1500, 'lab_total' => 1600, 'pharmacy_total' => 0,
            'total_amount' => 3100, 'amount_paid' => 1500, 'status' => 'partially_paid',
        ]);
        $pmtPart = Payment::firstOrCreate(['payment_number' => 'PMT-20261230-P201'], [
            'invoice_id' => $partialInv->id, 'cashier_session_id' => $openSession->id, 'cashier_id' => $cashier->id,
            'amount' => 1500, 'payment_method' => 'M-PESA', 'reference_number' => 'SKJ91820LP', 'status' => 'completed',
        ]);
        Receipt::firstOrCreate(['receipt_number' => 'RCT-000101'], [
            'payment_id' => $pmtPart->id, 'invoice_id' => $partialInv->id, 'patient_id' => $patients['PT-2026-0103']->id,
            'cashier_id' => $cashier->id, 'amount_paid' => 1500, 'previous_balance' => 3100, 'new_balance' => 1600,
        ]);

        // 5f. Discharged complete encounters with paid invoices, labs, dispensed meds, receipts
        $completedCases = [
            [
                'enc' => 'ENC-2026-01015', 'pat' => 'PT-2026-0101', 'dx' => 'Uncomplicated Malaria (Confirmed)',
                'hpi' => 'High fever, chills, and headache x 2 days.', 'plan' => 'AL 20/120mg full course + Paracetamol.',
                'lab' => $labMalaria, 'result' => 'Positive (+)', 'drug' => $al, 'qty' => 1, 'drug_price' => 150,
                'method' => 'M-PESA', 'ref' => 'SKH44821ZX', 'days_ago' => 1, 'inv' => 'INV-20261229-1015', 'pmt' => 'PMT-20261229-1015', 'rct' => 'RCT-000102',
            ],
            [
                'enc' => 'ENC-2026-01016', 'pat' => 'PT-2026-0105', 'dx' => 'Essential Hypertension — Follow-up',
                'hpi' => 'Routine BP clinic visit, good medication adherence.', 'plan' => 'Continue Amlodipine 5mg OD, review in 30 days.',
                'lab' => $labRft, 'result' => 'Urea 4.8 mmol/L, Cr 88 umol/L (Normal)', 'drug' => $amlodipine, 'qty' => 30, 'drug_price' => 12,
                'method' => 'Insurance', 'ref' => 'NHIF-8839201', 'days_ago' => 1, 'inv' => 'INV-20261229-1016', 'pmt' => 'PMT-20261229-1016', 'rct' => 'RCT-000103',
            ],
            [
                'enc' => 'ENC-2026-01017', 'pat' => 'PT-2026-0109', 'dx' => 'Type 2 Diabetes Mellitus — Stable',
                'hpi' => 'Quarterly diabetic clinic review, no hypoglycaemia.', 'plan' => 'Continue Metformin 500mg BD, diet reinforcement.',
                'lab' => $labRbs, 'result' => '6.4 mmol/L (Controlled)', 'drug' => $metformin, 'qty' => 60, 'drug_price' => 10,
                'method' => 'Card', 'ref' => 'POS-771294', 'days_ago' => 2, 'inv' => 'INV-20261228-1017', 'pmt' => 'PMT-20261228-1017', 'rct' => 'RCT-000104',
            ],
            [
                'enc' => 'ENC-2026-01018', 'pat' => 'PT-2026-0112', 'dx' => 'Acute Musculoskeletal Back Pain',
                'hpi' => 'Lower back pain following heavy lifting 2 days ago.', 'plan' => 'Short course analgesia + physiotherapy advice.',
                'lab' => $labTyph, 'result' => 'Negative', 'drug' => $ibuprofen, 'qty' => 15, 'drug_price' => 10,
                'method' => 'Cash', 'ref' => 'CSH-40128', 'days_ago' => 3, 'inv' => 'INV-20261227-1018', 'pmt' => 'PMT-20261227-1018', 'rct' => 'RCT-000105',
            ],
        ];

        foreach ($completedCases as $idx => $case) {
            $pat = $patients[$case['pat']];
            $when = now()->subDays($case['days_ago'])->setTime(10 + $idx, 15);
            $enc = $makeEncounter($case['enc'], $pat, 'OPD', 'discharged', $doctor->id, $when);

            Triage::firstOrCreate(['encounter_id' => $enc->id], [
                'nurse_id' => $nurse->id, 'bp' => '122/78', 'temp' => 36.7, 'pulse' => 76, 'spo2' => 98, 'weight' => 70, 'height' => 170,
                'priority' => 'Standard', 'chief_complaint' => $case['hpi'],
            ]);
            Consultation::firstOrCreate(['encounter_id' => $enc->id], [
                'doctor_id' => $doctor->id, 'history_presenting_illness' => $case['hpi'], 'physical_examination' => 'Alert, oriented, stable.',
                'diagnosis' => $case['dx'], 'treatment_plan' => $case['plan'],
            ]);
            LabOrder::firstOrCreate(['encounter_id' => $enc->id, 'lab_test_id' => $case['lab']->id], [
                'doctor_id' => $doctor->id, 'technician_id' => $labTech->id, 'status' => 'completed', 'result' => $case['result'],
            ]);
            Prescription::firstOrCreate(['encounter_id' => $enc->id, 'inventory_id' => $case['drug']->id], [
                'doctor_id' => $doctor->id, 'pharmacist_id' => $pharmacist->id, 'dosage' => 'As directed', 'frequency' => 'BD',
                'duration' => '7 days', 'quantity_prescribed' => $case['qty'], 'quantity_dispensed' => $case['qty'], 'status' => 'dispensed',
            ]);

            $labPrice = (float) $case['lab']->price;
            $pharmTotal = $case['qty'] * $case['drug_price'];
            $grand = 500 + $labPrice + $pharmTotal;

            PatientCharge::firstOrCreate(['charge_number' => 'CHG-' . $case['enc'] . '-C'], [
                'encounter_id' => $enc->id, 'patient_id' => $pat->id, 'service_catalogue_id' => $consultSrv?->id,
                'description' => 'General Outpatient Consultation (OPD)', 'quantity' => 1, 'unit_price' => 500, 'total_price' => 500, 'status' => 'paid', 'created_by' => $doctor->id,
            ]);
            PatientCharge::firstOrCreate(['charge_number' => 'CHG-' . $case['enc'] . '-L'], [
                'encounter_id' => $enc->id, 'patient_id' => $pat->id,
                'description' => 'Lab: ' . $case['lab']->name, 'quantity' => 1, 'unit_price' => $labPrice, 'total_price' => $labPrice, 'status' => 'paid', 'created_by' => $doctor->id,
            ]);
            PatientCharge::firstOrCreate(['charge_number' => 'CHG-' . $case['enc'] . '-P'], [
                'encounter_id' => $enc->id, 'patient_id' => $pat->id, 'inventory_id' => $case['drug']->id,
                'description' => "Pharmacy: {$case['drug']->item_name} ({$case['qty']} units)", 'quantity' => $case['qty'], 'unit_price' => $case['drug_price'], 'total_price' => $pharmTotal, 'status' => 'paid', 'created_by' => $pharmacist->id,
            ]);

            $inv = Invoice::firstOrCreate(['encounter_id' => $enc->id], [
                'invoice_number' => $case['inv'], 'consultation_fee' => 500, 'lab_total' => $labPrice, 'pharmacy_total' => $pharmTotal,
                'total_amount' => $grand, 'amount_paid' => $grand, 'status' => 'paid',
            ]);
            $pmt = Payment::firstOrCreate(['payment_number' => $case['pmt']], [
                'invoice_id' => $inv->id, 'cashier_session_id' => $closedBalanced->id, 'cashier_id' => $cashier->id,
                'amount' => $grand, 'payment_method' => $case['method'], 'reference_number' => $case['ref'], 'status' => 'completed',
            ]);
            Receipt::firstOrCreate(['receipt_number' => $case['rct']], [
                'payment_id' => $pmt->id, 'invoice_id' => $inv->id, 'patient_id' => $pat->id,
                'cashier_id' => $cashier->id, 'amount_paid' => $grand, 'previous_balance' => $grand, 'new_balance' => 0,
            ]);
        }

        // 5g. Reversed charge example (No-Deletion audit demo)
        PatientCharge::firstOrCreate(['charge_number' => 'CHG-20261229-REV1'], [
            'encounter_id' => $billEnc1->id, 'patient_id' => $patients['PT-2026-0106']->id,
            'description' => 'Lab: Duplicate Urinalysis Entry', 'quantity' => 1, 'unit_price' => 500, 'total_price' => 500,
            'status' => 'reversed', 'created_by' => $doctor->id, 'reversed_by' => $admin->id,
            'reversal_reason' => 'Duplicate order cancelled before specimen collection', 'reversed_at' => now()->subHours(2),
        ]);

        // 5h. Two-Man Rule Financial Adjustments
        FinancialAdjustment::firstOrCreate(['adjustment_number' => 'ADJ-20261230-0101'], [
            'type' => 'discount', 'invoice_id' => $unpaidInv->id, 'amount' => 250.00,
            'requested_by' => $cashier->id, 'approval_status' => 'pending',
            'reason' => 'Staff dependent compassionate discount request per HR policy.',
        ]);
        FinancialAdjustment::firstOrCreate(['adjustment_number' => 'ADJ-20261229-0100'], [
            'type' => 'write_off', 'invoice_id' => $partialInv->id, 'amount' => 100.00,
            'requested_by' => $cashier->id, 'approved_by' => $admin->id, 'approval_status' => 'approved',
            'reason' => 'Rounding waiver approved by accounts manager.', 'actioned_at' => now()->subHours(5),
        ]);

        // 6. Pharmacy Electronic Bin Card Audit Trail
        if (InventoryLog::count() === 0) {
            $logs = [
                ['inv' => $paracetamol, 'user' => $pharmacist, 'type' => 'RECEIVE', 'chg' => 500, 'before' => 500, 'after' => 1000, 'batch' => 'KEM-2026-A12', 'exp' => '2028-06-30', 'reason' => 'Monthly KEMSA procurement delivery'],
                ['inv' => $amox, 'user' => $pharmacist, 'type' => 'DISPENSE', 'chg' => -15, 'before' => 1215, 'after' => 1200, 'batch' => 'AMX-2026-04', 'exp' => '2027-11-30', 'reason' => 'Rx dispense for Faith Wambui Maina (ENC-2026-01013)'],
                ['inv' => $al, 'user' => $pharmacist, 'type' => 'DISPENSE', 'chg' => -1, 'before' => 451, 'after' => 450, 'batch' => 'AL-9022', 'exp' => '2027-09-30', 'reason' => 'Rx dispense for Samuel Ochieng (ENC-2026-01015)'],
                ['inv' => $amlodipine, 'user' => $pharmacist, 'type' => 'DISPENSE', 'chg' => -30, 'before' => 730, 'after' => 700, 'batch' => 'AML-331', 'exp' => '2028-03-31', 'reason' => 'Monthly refill for George Kariuki Njoroge'],
                ['inv' => $metformin, 'user' => $pharmacist, 'type' => 'DISPENSE', 'chg' => -60, 'before' => 910, 'after' => 850, 'batch' => 'MET-774', 'exp' => '2028-01-31', 'reason' => 'Quarterly Rx for Esther Nyambura Kamau'],
                ['inv' => $ibuprofen, 'user' => $pharmacist, 'type' => 'OTC_SALE', 'chg' => -10, 'before' => 810, 'after' => 800, 'batch' => 'IBU-552', 'exp' => '2027-12-31', 'reason' => 'Walk-in OTC sale (Paid via M-PESA)'],
                ['inv' => $ceftriaxone, 'user' => $admin, 'type' => 'DAMAGE_EXPIRED', 'chg' => -3, 'before' => 25, 'after' => 22, 'batch' => 'CEF-110', 'exp' => '2026-11-30', 'reason' => '3 vials damaged during cold-chain inspection; written off'],
            ];
            foreach ($logs as $i => $l) {
                $row = InventoryLog::create([
                    'inventory_id' => $l['inv']->id,
                    'user_id' => $l['user']->id,
                    'transaction_type' => $l['type'],
                    'quantity_change' => $l['chg'],
                    'balance_before' => $l['before'],
                    'balance_after' => $l['after'],
                    'batch_number' => $l['batch'],
                    'expiry_date' => $l['exp'],
                    'reason' => $l['reason'],
                ]);
                $row->timestamps = false;
                $row->created_at = now()->subHours(28 - ($i * 3));
                $row->updated_at = $row->created_at;
                $row->save();
            }
        }

        // 7. Rich Inpatient Ward Census (ICU High-EWS Alert, Maternity, Pediatric, General + Cleaning/Maintenance beds)
        $admitDemo = function (string $admNo, Patient $patient, string $bedCode, string $reason, string $type, int $daysAgo, User $doc, User $nrs, array $vitalData, array $soap, array $meds, array $care, ?array $labReq = null) {
            if (Admission::where('admission_number', $admNo)->exists()) {
                return;
            }
            $bed = Bed::where('bed_number', $bedCode)->first();
            if (! $bed || $bed->status === 'occupied') {
                return;
            }
            if (Admission::where('patient_id', $patient->id)->where('status', 'admitted')->exists()) {
                return;
            }

            $adm = Admission::create([
                'admission_number' => $admNo,
                'patient_id' => $patient->id,
                'bed_id' => $bed->id,
                'admission_date' => now()->subDays($daysAgo)->setTime(11, 20),
                'admission_type' => $type,
                'admission_reason' => $reason,
                'doctor_id' => $doc->id,
                'nurse_in_charge_id' => $nrs->id,
                'status' => 'admitted',
            ]);
            $bed->update(['status' => 'occupied', 'notes' => null]);

            BedMovement::create([
                'admission_id' => $adm->id, 'from_bed_id' => null, 'to_bed_id' => $bed->id,
                'moved_by' => $nrs->id, 'reason' => 'Initial Admission (' . ucfirst($type) . ')', 'moved_at' => $adm->admission_date,
            ]);

            InpatientVital::create([...$vitalData, 'admission_id' => $adm->id, 'recorded_by' => $nrs->id, 'recorded_at' => now()->subMinutes(35)]);
            WardRoundNote::create([...$soap, 'admission_id' => $adm->id, 'clinician_id' => $doc->id, 'rounded_at' => now()->subHours(3)]);

            foreach ($meds as $med) {
                $ipm = InpatientMedication::create([
                    'admission_id' => $adm->id, 'prescribed_by' => $doc->id,
                    'drug_name' => $med['name'], 'dosage' => $med['dose'], 'route' => $med['route'],
                    'frequency' => $med['freq'], 'special_instructions' => $med['note'] ?? null,
                    'start_time' => $adm->admission_date, 'status' => 'active',
                ]);
                MedicationAdministration::create([
                    'inpatient_medication_id' => $ipm->id, 'nurse_id' => $nrs->id,
                    'scheduled_time' => now()->subHours(2), 'administered_time' => $med['admin'] === 'given' ? now()->subHours(2) : null,
                    'status' => $med['admin'], 'omission_reason' => $med['omit'] ?? null,
                ]);
            }

            NursingAssessment::create([...$care, 'admission_id' => $adm->id, 'nurse_id' => $nrs->id, 'assessed_at' => now()->subHours(2)]);

            if ($labReq) {
                InpatientLabRequest::create([...$labReq, 'admission_id' => $adm->id, 'ordered_by' => $doc->id, 'ordered_at' => now()->subHours(1)]);
            }
        };

        // High-EWS ICU patient -> triggers live Clinical Escalation Alert on Dashboard & tops Handover Board
        $admitDemo(
            'ADM-20261228-I01', $patients['PT-2026-0105'], 'ICU-02', 'Severe Sepsis secondary to Community-Acquired Pneumonia', 'emergency', 2, $doctor2, $nurse2,
            ['temperature' => 39.2, 'systolic_bp' => 88, 'diastolic_bp' => 56, 'pulse_rate' => 128, 'respiratory_rate' => 26, 'spo2' => 90, 'pain_score' => 5, 'nurse_notes' => 'On 4L/min O2 via nasal prongs; MO notified STAT'],
            ['subjective' => 'Shortness of breath and rigors overnight.', 'objective' => 'Bibasal crackles, cool peripheries, cap refill 3s.', 'assessment' => 'Severe sepsis, hypoxic respiratory distress — NEWS2 high risk.', 'plan' => 'Titrate O2 to maintain SpO2 >= 94%, repeat lactate & blood cultures, IV Ceftriaxone + fluids.'],
            [
                ['name' => 'Ceftriaxone 1g Powder for Injection', 'dose' => '2g', 'route' => 'IV', 'freq' => 'OD', 'note' => 'Slow IV over 5 min', 'admin' => 'given'],
                ['name' => 'Normal Saline 0.9% 500ml IV', 'dose' => '500mL', 'route' => 'Infusion', 'freq' => 'QDS', 'note' => 'Monitor urine output hourly', 'admin' => 'given'],
            ],
            ['fall_risk_score' => 65, 'pressure_ulcer_score' => 11, 'fluid_intake_ml' => 1850, 'fluid_output_ml' => 950, 'nursing_care_plan' => 'Continuous SpO2/ECG monitoring, 2-hourly turns, strict hourly I/O chart.', 'shift_handover_notes' => 'Watch BP & SpO2 closely. Notify Dr. Kamau immediately if SBP < 85 or UO < 30 mL/hr.'],
            ['test_name' => 'Blood Culture & Sensitivity', 'priority' => 'stat', 'status' => 'sample_collected', 'clinical_notes' => 'Drawn prior to afternoon antibiotic dose']
        );

        // Pediatric Ward patient (Medium stability monitoring)
        $admitDemo(
            'ADM-20261229-P01', $patients['PT-2026-0110'], 'PED-02', 'Acute Gastroenteritis with Moderate Dehydration', 'emergency', 1, $doctor, $nurse,
            ['temperature' => 38.1, 'systolic_bp' => 98, 'diastolic_bp' => 62, 'pulse_rate' => 118, 'respiratory_rate' => 22, 'spo2' => 97, 'pain_score' => 2, 'nurse_notes' => 'Tolerating small sips of ORS; mother at bedside'],
            ['subjective' => '2 loose stools overnight, improved appetite.', 'objective' => 'Moist mucous membranes, skin turgor returning promptly.', 'assessment' => 'Recovering acute gastroenteritis, hydration improving.', 'plan' => 'Continue Plan B ORS, zinc 20mg OD, consider discharge tomorrow if tolerating feeds.'],
            [
                ['name' => 'ORS (Oral Rehydration Salts) Sachet', 'dose' => '200mL', 'route' => 'PO', 'freq' => 'PRN', 'note' => 'After each loose stool', 'admin' => 'given'],
            ],
            ['fall_risk_score' => 35, 'pressure_ulcer_score' => 20, 'fluid_intake_ml' => 920, 'fluid_output_ml' => 680, 'nursing_care_plan' => 'Strict stool & urine count, cot sides raised, parent education on ORS.', 'shift_handover_notes' => 'Review morning weight and rehydration status.'],
            ['test_name' => 'Stool Routine and Microscopy', 'priority' => 'urgent', 'status' => 'completed', 'results' => 'No ova/cysts seen; mild mucus']
        );

        // Maternity Wing patient (Stable post-CS)
        $admitDemo(
            'ADM-20261228-M01', $patients['PT-2026-0104'], 'MAT-02', 'Post-Caesarean Section Recovery (Day 2)', 'elective', 2, $doctor, $nurse2,
            ['temperature' => 36.8, 'systolic_bp' => 116, 'diastolic_bp' => 74, 'pulse_rate' => 78, 'respiratory_rate' => 16, 'spo2' => 99, 'pain_score' => 2, 'nurse_notes' => 'Fundus firm, lochia normal, breast-feeding well'],
            ['subjective' => 'Mobilizing well around ward, minimal incisional discomfort.', 'objective' => 'Dressing clean and dry, abdomen soft.', 'assessment' => 'Uneventful Day 2 post-CS recovery.', 'plan' => 'Convert IV analgesia to oral, check Hb tomorrow morning prior to discharge planning.'],
            [
                ['name' => 'Paracetamol 500mg Tabs', 'dose' => '1g', 'route' => 'PO', 'freq' => 'TDS', 'admin' => 'given'],
                ['name' => 'Metronidazole 400mg Tabs', 'dose' => '400mg', 'route' => 'PO', 'freq' => 'TDS', 'note' => 'Give with food', 'admin' => 'omitted', 'omit' => 'Delayed until after breakfast'],
            ],
            ['fall_risk_score' => 20, 'pressure_ulcer_score' => 21, 'fluid_intake_ml' => 1600, 'fluid_output_ml' => 1450, 'nursing_care_plan' => 'Daily wound dressing check, breastfeeding support, ambulation.', 'shift_handover_notes' => 'Awaiting repeat Hb before finalizing Day 3 discharge summary.'],
            ['test_name' => 'Full Blood Count (CBC / FBC)', 'priority' => 'routine', 'status' => 'pending', 'clinical_notes' => 'Post-op Day 2 Hb check']
        );

        // Set turnaround cleaning & maintenance beds for realistic capacity donut
        $cleanBed1 = Bed::where('bed_number', 'GEN-05')->where('status', 'available')->first();
        if ($cleanBed1) {
            $cleanBed1->update(['status' => 'cleaning', 'notes' => 'Terminal cleaning & fresh linen change in progress']);
            BedCleaningLog::firstOrCreate(
                ['bed_id' => $cleanBed1->id, 'status' => 'in_progress'],
                ['housekeeper_id' => $nurse->id, 'started_at' => now()->subMinutes(25), 'remarks' => 'Post-discharge turnaround']
            );
        }
        $cleanBed2 = Bed::where('bed_number', 'MAT-04')->where('status', 'available')->first();
        if ($cleanBed2) {
            $cleanBed2->update(['status' => 'cleaning', 'notes' => 'Sanitizing bed rails and mattress cover']);
        }
        $maintBed = Bed::where('bed_number', 'GEN-06')->where('status', 'available')->first();
        if ($maintBed) {
            $maintBed->update(['status' => 'maintenance', 'notes' => 'Bed side-rail latch awaiting biomedical repair']);
        }

        // 8. Patient Portal Appointments
        if ($patientUser && Appointment::count() === 0) {
            Appointment::create([
                'patient_id' => $patientUser->id, 'doctor_id' => $doctor->id, 'name' => $patientUser->name,
                'email' => $patientUser->email, 'phone' => $patientUser->phone ?? '+254722334455',
                'date' => now()->addDays(2)->toDateString(), 'time' => '09:30:00',
                'reason' => 'Follow-up blood pressure and medication review', 'status' => 'approved',
            ]);
            Appointment::create([
                'patient_id' => $patientUser->id, 'doctor_id' => $doctor->id, 'name' => $patientUser->name,
                'email' => $patientUser->email, 'phone' => $patientUser->phone ?? '+254722334455',
                'date' => now()->addDays(5)->toDateString(), 'time' => '14:00:00',
                'reason' => 'General wellness screening & lab check', 'status' => 'In Progress',
            ]);
            Appointment::create([
                'patient_id' => $patientUser->id, 'doctor_id' => $doctor2->id, 'name' => $patientUser->name,
                'email' => $patientUser->email, 'phone' => $patientUser->phone ?? '+254722334455',
                'date' => now()->subDays(10)->toDateString(), 'time' => '11:00:00',
                'reason' => 'Mild persistent headache', 'prescription' => "1. Paracetamol 500mg — 2 tabs TDS x 3 days\n2. Maintain oral hydration", 'status' => 'completed',
            ]);
        }

        // 9. Realistic Admin Audit Log history
        if (AdminAuditLog::count() <= 5 && $admin) {
            $auditEntries = [
                ['action' => 'staff.created', 'severity' => 'info', 'target_type' => 'User', 'target_label' => 'dr.kamau@lifecare.ke', 'summary' => 'Created staff account for Dr. Peter Kamau (doctor).'],
                ['action' => 'catalogue.price_changed', 'severity' => 'warning', 'target_type' => 'ServiceCatalogue', 'target_label' => 'SRV-CONS-002', 'summary' => 'Updated SRV-CONS-002 (Specialist Consultation): KES 1,200.00 → KES 1,500.00.'],
                ['action' => 'report.exported', 'severity' => 'info', 'target_type' => 'Export', 'target_label' => 'invoices', 'summary' => 'Exported CSV dataset: invoices.'],
                ['action' => 'security.session_revoked', 'severity' => 'warning', 'target_type' => 'User', 'target_label' => 'cashier@lifecare.ke', 'summary' => 'Revoked unattended terminal session on Billing Desk PC-2.'],
            ];
            foreach ($auditEntries as $i => $ae) {
                AdminAuditLog::create([
                    'user_id' => $admin->id,
                    ...$ae,
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'LifeCare HMS Seeder',
                    'created_at' => now()->subHours(18 - ($i * 4)),
                ]);
            }
        }
    }
}

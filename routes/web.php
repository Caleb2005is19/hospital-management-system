<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LabController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PatientHistoryController;
use App\Http\Controllers\PharmacyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RevenueControlController;
use App\Http\Controllers\TriageController;
use App\Http\Controllers\WardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [HomeController::class, 'index'])->name('admin.dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/print_pdf/{id}', [HomeController::class, 'print_pdf'])->name('print_pdf');

    Route::middleware('role:patient')->group(function () {
        Route::post('/appointments', [HomeController::class, 'upload_appointment'])->name('appointments.store');
    });

    Route::middleware('role:admin,receptionist,nurse,doctor')->group(function () {
        Route::get('/patients', [PatientController::class, 'index'])->name('patients.index');
        Route::post('/patients', [PatientController::class, 'store'])->name('patients.store');
        Route::post('/patients/{id}/encounter', [PatientController::class, 'startEncounter'])->name('patients.encounter');
    });

    Route::middleware('role:admin,nurse')->group(function () {
        Route::get('/triage', [TriageController::class, 'index'])->name('triage.index');
        Route::get('/triage/{encounter}', [TriageController::class, 'create'])->name('triage.create');
        Route::post('/triage/{encounter}', [TriageController::class, 'store'])->name('triage.store');
    });

    Route::middleware('role:admin,doctor')->group(function () {
        Route::get('/doctor/queue', [DoctorController::class, 'index'])->name('doctor.queue');
        Route::get('/doctor/consult/{encounter}', [DoctorController::class, 'consult'])->name('doctor.consult');
        Route::post('/doctor/consult/{encounter}', [DoctorController::class, 'store'])->name('doctor.store');
        Route::post('/lab/order/{encounter}', [LabController::class, 'storeOrder'])->name('lab.order');
        Route::post('/pharmacy/prescription/{encounter}', [PharmacyController::class, 'storePrescription'])->name('pharmacy.prescription.store');
    });

    Route::middleware('role:admin,lab_tech,doctor')->group(function () {
        Route::get('/lab/queue', [LabController::class, 'index'])->name('lab.index');
        Route::get('/lab/print/{encounter}', [LabController::class, 'printReport'])->name('lab.print');
    });

    Route::middleware('role:admin,lab_tech')->group(function () {
        Route::post('/lab/result/{order}', [LabController::class, 'update'])->name('lab.result');
        Route::put('/lab/order/{id}', [LabController::class, 'update'])->name('lab.update');
    });

    Route::middleware('role:admin,pharmacist,doctor')->group(function () {
        Route::get('/pharmacy', [PharmacyController::class, 'index'])->name('pharmacy.index');
        Route::get('/pharmacy/print/{encounter}', [PharmacyController::class, 'printLabel'])->name('pharmacy.print');
    });

    Route::middleware('role:admin,pharmacist')->group(function () {
        Route::post('/pharmacy/dispense/{prescription}', [PharmacyController::class, 'dispense'])->name('pharmacy.dispense');
        Route::post('/pharmacy/otc-sale', [PharmacyController::class, 'otcSale'])->name('pharmacy.otc');
        Route::post('/pharmacy/drugs', [PharmacyController::class, 'storeDrug'])->name('pharmacy.drug.store');
        Route::post('/pharmacy/adjust/{inventory}', [PharmacyController::class, 'adjustStock'])->name('pharmacy.adjust');
        Route::get('/pharmacy/prescription/{id}', function () {
            return redirect()->route('pharmacy.index')->with('error', 'Dispense action requires confirmation.');
        });
    });

    Route::middleware('role:admin,cashier')->group(function () {
        Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
        Route::get('/billing/encounter/{encounter}', [BillingController::class, 'show'])->name('billing.show');
        Route::post('/billing/payment/{invoice}', [BillingController::class, 'processPayment'])->name('billing.payment');
        Route::get('/billing/print/{encounter}', [BillingController::class, 'printEncounterReceipt'])->name('billing.print');
        Route::post('/billing/session/start', [BillingController::class, 'startSession'])->name('billing.session.start');
        Route::post('/billing/session/end/{session}', [BillingController::class, 'endSession'])->name('billing.session.end');
        Route::get('/billing/receipt/{receipt}', [BillingController::class, 'printReceipt'])->name('billing.receipt.print');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/revenue-control', [RevenueControlController::class, 'index'])->name('revenue.index');
        Route::post('/revenue-control/adjustment/request', [RevenueControlController::class, 'requestAdjustment'])->name('revenue.adjustment.request');
        Route::post('/revenue-control/adjustment/action/{adjustment}', [RevenueControlController::class, 'actionAdjustment'])->name('revenue.adjustment.action');
        Route::post('/revenue-control/charge/reverse/{charge}', [RevenueControlController::class, 'reverseCharge'])->name('revenue.charge.reverse');

        Route::get('/employees', [AdminController::class, 'show_employees'])->name('employees.index');
        Route::get('/employees/create', [AdminController::class, 'add_doctor_view'])->name('employees.create');
        Route::post('/employees/store', [AdminController::class, 'store_employee'])->name('employees.store');
        Route::get('/employees/edit/{id}', [AdminController::class, 'edit_employee_view'])->name('employees.edit');
        Route::post('/employees/update/{id}', [AdminController::class, 'edit_employee'])->name('employees.update');
        Route::delete('/employees/delete/{id}', [AdminController::class, 'delete_employee'])->name('employees.delete');
        Route::delete('/employees/{id}', [AdminController::class, 'delete_employee'])->name('employees.destroy');
        Route::get('/add_doctor_view', fn () => redirect()->route('employees.index'));
        Route::post('/edit_employee/{id}', [AdminController::class, 'edit_employee']);
    });

    Route::middleware('role:admin,doctor,nurse,receptionist,lab_tech,pharmacist')->group(function () {
        Route::get('/patient-records', [PatientHistoryController::class, 'index'])->name('ehr.index');
        Route::get('/patient-records/{id}/history', [PatientHistoryController::class, 'show'])->name('patients.history');
        Route::get('/api/patients/{id}/history', [PatientHistoryController::class, 'apiHistory'])->name('patients.api.history');

        Route::get('/wards', [WardController::class, 'index'])->name('wards.index');
        Route::get('/admissions/{id}/chart', [WardController::class, 'showChart'])->name('wards.chart');
        Route::get('/wards-handover', [WardController::class, 'handoverBoard'])->name('wards.handover');

        Route::get('/download-manual', function () {
            $content = "HOSPITAL MANAGEMENT SYSTEM (HMS) & EHR MANUAL\n"
                ."Version: 2.4.0-PROD | Laravel / PHP\n\n"
                ."1. SYSTEM OVERVIEW:\n"
                ."The platform coordinates Reception, Triage, Doctor, Laboratory, Pharmacy, Billing, and EHR.\n\n"
                ."2. WORKFLOW LIFECYCLE:\n"
                ."Reception (/patients) -> Triage (/triage) -> Doctor (/doctor/queue) -> Lab & Pharmacy -> Billing (/billing) -> EHR (/patient-records)\n\n"
                ."3. ROLE ACCESS MATRIX:\n"
                ."- Receptionist: Register walk-ins, search returning patients, check-in.\n"
                ."- Nurse: Capture BP, Temp, Pulse, SpO2, and Weight. Ward care.\n"
                ."- Doctor: Clinical review, diagnoses, diagnostic lab orders, electronic prescriptions.\n"
                ."- Laboratory: Specimen collection, result logging, diagnostic reporting.\n"
                ."- Pharmacy: Stock verification, prescription dispensing, OTC point-of-sale.\n"
                ."- Cashier: Invoice consolidation, Cash/M-Pesa payment collection, official receipts.\n"
                ."- Admin: Staff management (/employees) and revenue adjustments (/revenue-control).\n\n"
                ."4. QUICK TROUBLESHOOTING:\n"
                ."- 419 Page Expired: Press Ctrl+F5, re-login.\n"
                ."- 500 / Blank Screen: Run 'php artisan optimize:clear' in terminal.\n"
                ."- Patient missing in Doctor room: Ensure triage vitals were submitted.\n"
                ."- Access denied: Your account role does not include that workstation. Ask an administrator.\n";

            return response($content)
                ->header('Content-Type', 'application/msword')
                ->header('Content-Disposition', 'attachment; filename="HMS_Operations_Manual.doc"');
        })->name('manual.download');
    });

    Route::middleware('role:admin,nurse,doctor,receptionist')->group(function () {
        Route::post('/wards/store', [WardController::class, 'storeWard'])->name('wards.store');
        Route::post('/wards/admit', [WardController::class, 'admitPatient'])->name('wards.admit');
    });

    Route::middleware('role:admin,nurse,doctor')->group(function () {
        Route::match(['post', 'patch'], '/wards/beds/{bed}/status', [WardController::class, 'updateBedStatus'])->name('wards.beds.status');
        Route::post('/wards/discharge/{id}', [WardController::class, 'dischargePatient'])->name('wards.discharge');
        Route::post('/admissions/{id}/vitals', [WardController::class, 'storeVital'])->name('wards.vitals.store');
        Route::post('/admissions/{id}/notes', [WardController::class, 'storeRoundNote'])->name('wards.notes.store');
        Route::post('/admissions/{id}/medications', [WardController::class, 'storeMedication'])->name('wards.medications.store');
        Route::post('/admissions/{id}/transfer', [WardController::class, 'transferBed'])->name('wards.transfer');
        Route::post('/admissions/{id}/nursing-care', [WardController::class, 'storeNursingCare'])->name('wards.nursing.store');
        Route::post('/admissions/{id}/lab-requests', [WardController::class, 'storeLabRequest'])->name('wards.labs.store');
        Route::post('/inpatient-labs/{id}/update', [WardController::class, 'updateLabRequest'])->name('wards.labs.update');
        Route::post('/inpatient-meds/{id}/discontinue', [WardController::class, 'discontinueMedication'])->name('wards.meds.discontinue');
        Route::post('/wards-handover/takeover', [WardController::class, 'acknowledgeShiftTakeover'])->name('wards.handover.takeover');
    });

    Route::middleware('role:admin,nurse')->group(function () {
        Route::post('/inpatient-meds/{id}/administer', [WardController::class, 'logMedAdministration'])->name('wards.meds.administer');
    });

    Route::middleware('role:admin,nurse,doctor')->group(function () {
        Route::get('/admissions/{id}/notes', fn ($id) => redirect()->route('wards.chart', $id));
        Route::get('/admissions/{id}/vitals', fn ($id) => redirect()->route('wards.chart', $id));
        Route::get('/admissions/{id}/medications', fn ($id) => redirect()->route('wards.chart', $id));
        Route::get('/admissions/{id}/nursing-care', fn ($id) => redirect()->route('wards.chart', $id));
        Route::get('/admissions/{id}/lab-requests', fn ($id) => redirect()->route('wards.chart', $id));
    });
});

require __DIR__.'/auth.php';
require __DIR__.'/manual.php';

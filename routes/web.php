<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\TriageController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\LabController;
use App\Http\Controllers\PharmacyController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\RevenueControlController;
use App\Http\Controllers\AdminController;


Route::get('/', function () {
    return redirect('/login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    
    // Core Home & Dashboard
    Route::get('/home', [HomeController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [HomeController::class, 'index'])->name('admin.dashboard');

    // Profile Settings
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // 1. Reception & Patients
    Route::get('/patients', [PatientController::class, 'index'])->name('patients.index');
    Route::post('/patients', [PatientController::class, 'store'])->name('patients.store');
    Route::post('/patients/{id}/encounter', [PatientController::class, 'startEncounter'])->name('patients.encounter');

    // 2. Triage Module
    Route::get('/triage', [TriageController::class, 'index'])->name('triage.index');
    Route::get('/triage/{encounter}', [TriageController::class, 'create'])->name('triage.create');
    Route::post('/triage/{encounter}', [TriageController::class, 'store'])->name('triage.store');

    // 3. Doctor Portal
    Route::get('/doctor/queue', [DoctorController::class, 'index'])->name('doctor.queue');
    Route::get('/doctor/consult/{encounter}', [DoctorController::class, 'consult'])->name('doctor.consult');
    Route::post('/doctor/consult/{encounter}', [DoctorController::class, 'store'])->name('doctor.store');

    // 4. Laboratory Diagnostics
    Route::get('/lab/queue', [LabController::class, 'index'])->name('lab.index');
    Route::post('/lab/order/{encounter}', [LabController::class, 'storeOrder'])->name('lab.order');
    Route::post('/lab/result/{order}', [LabController::class, 'updateResult'])->name('lab.result');
    Route::get('/lab/print/{encounter}', [LabController::class, 'printReport'])->name('lab.print');

    // 5. Pharmacy Dispensary, POS & Inventory
    Route::get('/pharmacy', [PharmacyController::class, 'index'])->name('pharmacy.index');
    Route::post('/pharmacy/prescription/{encounter}', [PharmacyController::class, 'storePrescription'])->name('pharmacy.prescription.store');
    Route::post('/pharmacy/dispense/{prescription}', [PharmacyController::class, 'dispense'])->name('pharmacy.dispense');
    Route::post('/pharmacy/otc-sale', [PharmacyController::class, 'otcSale'])->name('pharmacy.otc');
    Route::post('/pharmacy/drugs', [PharmacyController::class, 'storeDrug'])->name('pharmacy.drug.store');
    Route::post('/pharmacy/adjust/{inventory}', [PharmacyController::class, 'adjustStock'])->name('pharmacy.adjust');
    Route::get('/pharmacy/print/{encounter}', [PharmacyController::class, 'printLabel'])->name('pharmacy.print');

    // 6. Billing & Cashier Desk
    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::get('/billing/encounter/{encounter}', [BillingController::class, 'show'])->name('billing.show');
    Route::post('/billing/payment/{invoice}', [BillingController::class, 'processPayment'])->name('billing.payment');
  Route::get('/billing/print/{encounter}', [BillingController::class, 'printReceipt'])->name('billing.print');
      // Billing & Cashier Session Routes
    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::post('/billing/session/start', [BillingController::class, 'startSession'])->name('billing.session.start');
    Route::post('/billing/session/end/{session}', [BillingController::class, 'endSession'])->name('billing.session.end');
    Route::get('/billing/encounter/{encounter}', [BillingController::class, 'show'])->name('billing.show');
    Route::post('/billing/payment/{invoice}', [BillingController::class, 'processPayment'])->name('billing.payment');
    Route::get('/billing/receipt/{receipt}', [BillingController::class, 'printReceipt'])->name('billing.receipt.print');

      // 7. Revenue Protection & Anti-Fraud Control Center
    Route::get('/revenue-control', [RevenueControlController::class, 'index'])->name('revenue.index');
    Route::post('/revenue-control/adjustment/request', [RevenueControlController::class, 'requestAdjustment'])->name('revenue.adjustment.request');
    Route::post('/revenue-control/adjustment/action/{adjustment}', [RevenueControlController::class, 'actionAdjustment'])->name('revenue.adjustment.action');
    Route::post('/revenue-control/charge/reverse/{charge}', [RevenueControlController::class, 'reverseCharge'])->name('revenue.charge.reverse');
      // Staff & Employee Management
    Route::get('/employees', [AdminController::class, 'show_employees'])->name('employees.index');
    Route::get('/employees/create', [AdminController::class, 'add_doctor_view'])->name('employees.create');
    Route::post('/employees/store', [AdminController::class, 'store_employee'])->name('employees.store');
    Route::get('/employees/edit/{id}', [AdminController::class, 'edit_employee_view'])->name('employees.edit');
    Route::post('/employees/update/{id}', [AdminController::class, 'edit_employee'])->name('employees.update');
    Route::delete('/employees/delete/{id}', [AdminController::class, 'delete_employee'])->name('employees.delete');
    Route::delete('/employees/{id}', [AdminController::class, 'delete_employee'])->name('employees.destroy');
Route::get('/print_pdf/{id}', [HomeController::class, 'print_pdf'])->name('print_pdf');





});

require __DIR__ . '/auth.php';

Route::put('/lab/order/{id}', [\App\Http\Controllers\LabController::class, 'update'])->name('lab.update')->middleware(['auth']);

// Longitudinal Patient Medical Records / EHR
Route::middleware(['auth'])->group(function () {
    Route::get('/patient-records', [\App\Http\Controllers\PatientHistoryController::class, 'index'])->name('ehr.index');
    Route::get('/patient-records/{id}/history', [\App\Http\Controllers\PatientHistoryController::class, 'show'])->name('patients.history');
    Route::get('/api/patients/{id}/history', [\App\Http\Controllers\PatientHistoryController::class, 'apiHistory'])->name('patients.api.history');
});

// Direct Manual Download Route
Route::get('/download-manual', function () {
    $content = "HOSPITAL MANAGEMENT SYSTEM (HMS) & EHR MANUAL\n"
             . "Version: 2.4.0-PROD | Laravel 12 / PHP 8.5\n\n"
             . "1. SYSTEM OVERVIEW:\n"
             . "The platform coordinates Reception, Triage, Doctor, Laboratory, Pharmacy, Billing, and EHR.\n\n"
             . "2. WORKFLOW LIFECYCLE:\n"
             . "Reception (/patients) -> Triage (/triage) -> Doctor (/doctor/queue) -> Lab & Pharmacy -> Billing (/billing) -> EHR (/patient-records)\n\n"
             . "3. ROLE ACCESS MATRIX:\n"
             . "- Receptionist: Register walk-ins, search returning patients, check-in.\n"
             . "- Nurse: Capture BP, Temp, Pulse, SpO2, and Weight.\n"
             . "- Doctor: Clinical review, diagnoses, diagnostic lab orders, electronic prescriptions.\n"
             . "- Laboratory: Specimen collection, result logging, diagnostic reporting.\n"
             . "- Pharmacy: Stock verification, prescription dispensing, OTC point-of-sale.\n"
             . "- Cashier: Invoice consolidation, Cash/M-Pesa payment collection, official receipts.\n"
             . "- Admin: Staff management (/employees) and revenue adjustments (/revenue-control).\n\n"
             . "4. QUICK TROUBLESHOOTING:\n"
             . "- 419 Page Expired: Press Ctrl+F5, re-login.\n"
             . "- 500 / Blank Screen: Run 'php artisan optimize:clear' in terminal.\n"
             . "- Patient missing in Doctor room: Ensure triage vitals were submitted.\n"
             . "- SQLite Database Locked: Reduce concurrent writes and retry after 5s.\n";

    return response($content)
        ->header('Content-Type', 'application/msword')
        ->header('Content-Disposition', 'attachment; filename="HMS_Operations_Manual.doc"');
})->middleware(['auth']);
require __DIR__.'/manual.php';

// Ward & Bed Management Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/wards', [App\Http\Controllers\WardController::class, 'index'])->name('wards.index');
    Route::post('/wards/store', [App\Http\Controllers\WardController::class, 'storeWard'])->name('wards.store');
    Route::post('/wards/admit', [App\Http\Controllers\WardController::class, 'admitPatient'])->name('wards.admit');
    Route::post('/wards/discharge/{id}', [App\Http\Controllers\WardController::class, 'dischargePatient'])->name('wards.discharge');
});

// Inpatient Clinical Charting Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/admissions/{id}/chart', [App\Http\Controllers\WardController::class, 'showChart'])->name('wards.chart');
    Route::post('/admissions/{id}/vitals', [App\Http\Controllers\WardController::class, 'storeVital'])->name('wards.vitals.store');
    Route::post('/admissions/{id}/notes', [App\Http\Controllers\WardController::class, 'storeRoundNote'])->name('wards.notes.store');
    Route::post('/admissions/{id}/medications', [App\Http\Controllers\WardController::class, 'storeMedication'])->name('wards.medications.store');
});

// Inpatient Bed Transfer Route
Route::middleware(['auth'])->group(function () {
    Route::post('/admissions/{id}/transfer', [App\Http\Controllers\WardController::class, 'transferBed'])->name('wards.transfer');
});

// Inpatient MAR Administration Route
Route::middleware(['auth'])->group(function () {
    Route::post('/inpatient-meds/{id}/administer', [App\Http\Controllers\WardController::class, 'logMedAdministration'])->name('wards.meds.administer');
});

// Nursing Care & Handover Route
Route::middleware(['auth'])->group(function () {
    Route::post('/admissions/{id}/nursing-care', [App\Http\Controllers\WardController::class, 'storeNursingCare'])->name('wards.nursing.store');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/wards-handover', [App\Http\Controllers\WardController::class, 'handoverBoard'])->name('wards.handover');
    Route::post('/wards-handover/takeover', [App\Http\Controllers\WardController::class, 'acknowledgeShiftTakeover'])->name('wards.handover.takeover');
});

// Inpatient Lab Investigation Order Route
Route::middleware(['auth'])->group(function () {
    Route::post('/admissions/{id}/lab-requests', [App\Http\Controllers\WardController::class, 'storeLabRequest'])->name('wards.labs.store');
});

// Inpatient Action Fallback Redirects (Prevents MethodNotAllowed errors on browser reload)
Route::middleware(['auth'])->group(function () {
    Route::get('/admissions/{id}/notes', fn($id) => redirect()->route('wards.chart', $id));
    Route::get('/admissions/{id}/vitals', fn($id) => redirect()->route('wards.chart', $id));
    Route::get('/admissions/{id}/medications', fn($id) => redirect()->route('wards.chart', $id));
    Route::get('/admissions/{id}/nursing-care', fn($id) => redirect()->route('wards.chart', $id));
    Route::get('/admissions/{id}/lab-requests', fn($id) => redirect()->route('wards.chart', $id));
});

// Pharmacy dispense GET fallback / redirect
Route::middleware(['auth'])->group(function () {
    Route::get('/pharmacy/prescription/{id}', function($id) {
        return redirect()->route('pharmacy.index')->with('error', 'Dispense action requires confirmation.');
    });
});

// Legacy Add Doctor / Employee Fallback
Route::middleware(['auth'])->group(function () {
    Route::get('/add_doctor_view', fn() => redirect()->route('employees.index'));
});

Route::middleware(['auth'])->group(function () {
    Route::post('/edit_employee/{id}', [App\Http\Controllers\AdminController::class, 'edit_employee']);
});

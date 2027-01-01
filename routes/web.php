<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminOperationsController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LabController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PatientHistoryController;
use App\Http\Controllers\PharmacyController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RevenueControlController;
use App\Http\Controllers\TriageController;
use App\Http\Controllers\WardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware(['auth', 'verified', 'active', 'tenant'])->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [HomeController::class, 'index'])->name('admin.dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    /*
    |--------------------------------------------------------------------------
    | SaaS Platform System Administration (STRICTLY system_admin ONLY)
    | Hospital Managers & legacy hospital admins receive 403 Forbidden here.
    |--------------------------------------------------------------------------
    */
    Route::prefix('platform')->name('platform.')->middleware('role:system_admin')->group(function () {
        Route::get('/', [PlatformController::class, 'dashboard'])->name('dashboard');
        Route::get('/hospitals', [PlatformController::class, 'hospitals'])->name('hospitals.index');
        Route::post('/hospitals', [PlatformController::class, 'storeHospital'])->name('hospitals.store');
        Route::get('/hospitals/{hospital}', [PlatformController::class, 'showHospital'])->name('hospitals.show');
        Route::put('/hospitals/{hospital}', [PlatformController::class, 'updateHospital'])->name('hospitals.update');
        Route::post('/hospitals/{hospital}/toggle', [PlatformController::class, 'toggleHospital'])->name('hospitals.toggle');
        Route::put('/hospitals/{hospital}/modules', [PlatformController::class, 'updateHospitalOverrides'])->name('hospitals.modules');

        Route::get('/suites', [PlatformController::class, 'suites'])->name('suites.index');
        Route::post('/suites', [PlatformController::class, 'storeSuite'])->name('suites.store');
        Route::put('/suites/{suite}', [PlatformController::class, 'updateSuite'])->name('suites.update');

        Route::get('/audit', [PlatformController::class, 'auditLogs'])->name('audit.index');
    });

    Route::get('/print_pdf/{id}', [HomeController::class, 'print_pdf'])->name('print_pdf');

    Route::middleware(['role:patient', 'module:appointments'])->group(function () {
        Route::post('/appointments', [HomeController::class, 'upload_appointment'])->name('appointments.store');
    });

    /*
    |--------------------------------------------------------------------------
    | Patient Registration & Intake
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:admin,hospital_manager,receptionist,nurse,doctor', 'module:registration'])->group(function () {
        Route::get('/patients', [PatientController::class, 'index'])->name('patients.index');
        Route::post('/patients', [PatientController::class, 'store'])->name('patients.store');
        Route::post('/patients/{id}/encounter', [PatientController::class, 'startEncounter'])->name('patients.encounter');
    });

    /*
    |--------------------------------------------------------------------------
    | Outpatient Department (Triage & Consultation)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:admin,hospital_manager,nurse', 'module:outpatient'])->group(function () {
        Route::get('/triage', [TriageController::class, 'index'])->name('triage.index');
        Route::get('/triage/{encounter}', [TriageController::class, 'create'])->name('triage.create');
        Route::post('/triage/{encounter}', [TriageController::class, 'store'])->name('triage.store');
    });

    Route::middleware(['role:admin,hospital_manager,doctor', 'module:outpatient'])->group(function () {
        Route::get('/doctor/queue', [DoctorController::class, 'index'])->name('doctor.queue');
        Route::get('/doctor/consult/{encounter}', [DoctorController::class, 'consult'])->name('doctor.consult');
        Route::post('/doctor/consult/{encounter}', [DoctorController::class, 'store'])->name('doctor.store');
    });

    Route::middleware(['role:admin,hospital_manager,doctor,lab_manager', 'module:laboratory'])->group(function () {
        Route::post('/lab/order/{encounter}', [LabController::class, 'storeOrder'])->name('lab.order');
    });

    Route::middleware(['role:admin,hospital_manager,doctor', 'module:pharmacy'])->group(function () {
        Route::post('/pharmacy/prescription/{encounter}', [PharmacyController::class, 'storePrescription'])->name('pharmacy.prescription.store');
    });

    /*
    |--------------------------------------------------------------------------
    | Laboratory Diagnostics & Integrated Billing
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:admin,hospital_manager,lab_manager,lab_tech,doctor', 'module:laboratory'])->group(function () {
        Route::get('/lab/queue', [LabController::class, 'index'])->name('lab.index');
        Route::get('/lab/print/{encounter}', [LabController::class, 'printReport'])->name('lab.print');
    });

    Route::middleware(['role:admin,hospital_manager,lab_manager,lab_tech', 'module:laboratory'])->group(function () {
        Route::post('/lab/result/{order}', [LabController::class, 'update'])->name('lab.result');
        Route::put('/lab/order/{id}', [LabController::class, 'update'])->name('lab.update');
        Route::post('/lab/order/{id}/sync-billing', [LabController::class, 'syncBilling'])->name('lab.billing.sync');
    });

    Route::middleware(['role:admin,hospital_manager,lab_manager', 'module:laboratory'])->group(function () {
        Route::post('/lab/tests', [LabController::class, 'storeTest'])->name('lab.tests.store');
        Route::put('/lab/tests/{test}', [LabController::class, 'updateTest'])->name('lab.tests.update');
        Route::post('/lab/tests/{test}/toggle', [LabController::class, 'toggleTest'])->name('lab.tests.toggle');
    });

    /*
    |--------------------------------------------------------------------------
    | Pharmacy & Inventory
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:admin,hospital_manager,pharmacist,doctor', 'module:pharmacy'])->group(function () {
        Route::get('/pharmacy', [PharmacyController::class, 'index'])->name('pharmacy.index');
        Route::get('/pharmacy/print/{encounter}', [PharmacyController::class, 'printLabel'])->name('pharmacy.print');
    });

    Route::middleware(['role:admin,hospital_manager,pharmacist', 'module:pharmacy'])->group(function () {
        Route::post('/pharmacy/dispense/{prescription}', [PharmacyController::class, 'dispense'])->name('pharmacy.dispense');
        Route::post('/pharmacy/complete/{encounter}', [PharmacyController::class, 'completeOpdCheckout'])->name('pharmacy.complete');
        Route::post('/pharmacy/otc-sale', [PharmacyController::class, 'otcSale'])->name('pharmacy.otc');
        Route::post('/pharmacy/drugs', [PharmacyController::class, 'storeDrug'])->name('pharmacy.drug.store');
        Route::post('/pharmacy/adjust/{inventory}', [PharmacyController::class, 'adjustStock'])->name('pharmacy.adjust');
        Route::get('/pharmacy/prescription/{id}', function () {
            return redirect()->route('pharmacy.index')->with('error', 'Dispense action requires confirmation.');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Billing & Cashier Desk
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:admin,hospital_manager,cashier', 'module:billing'])->group(function () {
        Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
        Route::get('/billing/encounter/{encounter}', [BillingController::class, 'show'])->name('billing.show');
        Route::post('/billing/payment/{invoice}', [BillingController::class, 'processPayment'])->name('billing.payment');
        Route::get('/billing/print/{encounter}', [BillingController::class, 'printEncounterReceipt'])->name('billing.print');
        Route::post('/billing/session/start', [BillingController::class, 'startSession'])->name('billing.session.start');
        Route::post('/billing/session/end/{session}', [BillingController::class, 'endSession'])->name('billing.session.end');
        Route::get('/billing/receipt/{receipt}', [BillingController::class, 'printReceipt'])->name('billing.receipt.print');
    });

    /*
    |--------------------------------------------------------------------------
    | Hospital Management (Tenant-Scoped — NO access to /platform/*)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:admin,hospital_manager', 'module:revenue_control'])->group(function () {
        Route::get('/revenue-control', [RevenueControlController::class, 'index'])->name('revenue.index');
        Route::post('/revenue-control/adjustment/request', [RevenueControlController::class, 'requestAdjustment'])->name('revenue.adjustment.request');
        Route::post('/revenue-control/adjustment/action/{adjustment}', [RevenueControlController::class, 'actionAdjustment'])->name('revenue.adjustment.action');
        Route::post('/revenue-control/charge/reverse/{charge}', [RevenueControlController::class, 'reverseCharge'])->name('revenue.charge.reverse');
    });

    Route::middleware('role:admin,hospital_manager')->group(function () {
        Route::get('/employees', [AdminController::class, 'show_employees'])->name('employees.index');
        Route::get('/employees/create', [AdminController::class, 'add_doctor_view'])->name('employees.create');
        Route::post('/employees/store', [AdminController::class, 'store_employee'])->name('employees.store');
        Route::get('/employees/edit/{id}', [AdminController::class, 'edit_employee_view'])->name('employees.edit');
        Route::post('/employees/update/{id}', [AdminController::class, 'edit_employee'])->name('employees.update');
        Route::post('/employees/{id}/deactivate', [AdminController::class, 'deactivate_employee'])->name('employees.deactivate');
        Route::post('/employees/{id}/reactivate', [AdminController::class, 'reactivate_employee'])->name('employees.reactivate');
        Route::post('/employees/{id}/revoke-sessions', [AdminController::class, 'revoke_user_sessions'])->name('employees.sessions.revoke');
        Route::delete('/employees/delete/{id}', [AdminController::class, 'delete_employee'])->name('employees.delete');
        Route::delete('/employees/{id}', [AdminController::class, 'delete_employee'])->name('employees.destroy');
        Route::get('/add_doctor_view', fn () => redirect()->route('employees.index'));
        Route::post('/edit_employee/{id}', [AdminController::class, 'edit_employee']);

        Route::get('/admin/services', [AdminOperationsController::class, 'services'])->name('admin.services.index');
        Route::post('/admin/services', [AdminOperationsController::class, 'storeService'])->name('admin.services.store');
        Route::put('/admin/services/{service}', [AdminOperationsController::class, 'updateService'])->name('admin.services.update');
        Route::post('/admin/services/{service}/toggle', [AdminOperationsController::class, 'toggleService'])->name('admin.services.toggle');

        Route::get('/admin/departments', [DepartmentController::class, 'index'])->name('admin.departments.index');
        Route::post('/admin/departments', [DepartmentController::class, 'store'])->name('admin.departments.store');
        Route::put('/admin/departments/{department}', [DepartmentController::class, 'update'])->name('admin.departments.update');
        Route::put('/admin/hospital-settings', [DepartmentController::class, 'updateHospitalSettings'])->name('admin.settings.update');

        Route::get('/admin/security', [AdminOperationsController::class, 'security'])->name('admin.security.index');
        Route::delete('/admin/security/sessions/{sessionId}', [AdminOperationsController::class, 'revokeSession'])->name('admin.security.sessions.revoke');
        Route::post('/admin/security/sessions/revoke-others', [AdminOperationsController::class, 'revokeOtherSessions'])->name('admin.security.sessions.revoke-others');
    });

    Route::middleware(['role:admin,hospital_manager', 'module:reports'])->group(function () {
        Route::get('/admin/reports', [AdminOperationsController::class, 'reports'])->name('admin.reports.index');
        Route::get('/admin/reports/export/{dataset}', [AdminOperationsController::class, 'exportCsv'])->name('admin.reports.export');
    });

    /*
    |--------------------------------------------------------------------------
    | Electronic Health Records (EHR) & Manual
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:admin,hospital_manager,doctor,nurse,ward_manager,receptionist,lab_manager,lab_tech,pharmacist,radiologist', 'module:clinical_records'])->group(function () {
        Route::get('/patient-records', [PatientHistoryController::class, 'index'])->name('ehr.index');
        Route::get('/patient-records/{id}/history', [PatientHistoryController::class, 'show'])->name('patients.history');
        Route::get('/api/patients/{id}/history', [PatientHistoryController::class, 'apiHistory'])->name('patients.api.history');
    });

    Route::middleware('role:admin,hospital_manager,doctor,nurse,ward_manager,receptionist,lab_manager,lab_tech,pharmacist,radiologist')->group(function () {
        Route::get('/download-manual', function () {
            $content = "HOSPITAL MANAGEMENT SYSTEM (HMS) & EHR MANUAL\n"
                ."Version: 3.0.0-SAAS | Laravel / PHP\n\n"
                ."1. PLATFORM & SUITE ARCHITECTURE:\n"
                ."Each facility runs under its assigned suite (Clinic, Large Hospital, or Custom) with backend-enforced module entitlements.\n\n"
                ."2. WORKFLOW LIFECYCLE:\n"
                ."Reception (/patients) -> Triage (/triage) -> Doctor (/doctor/queue) -> Lab & Pharmacy -> Billing (/billing) -> EHR (/patient-records)\n\n"
                ."3. LABORATORY BILLING INTEGRITY:\n"
                ."Every billable lab order atomically creates one unique linked charge on the patient's encounter/admission billing ledger.\n";

            return response($content)
                ->header('Content-Type', 'application/msword')
                ->header('Content-Disposition', 'attachment; filename="HMS_Operations_Manual.doc"');
        })->name('manual.download');
    });

    /*
    |--------------------------------------------------------------------------
    | Inpatient Care, Wards & Nursing (Suite-Gated)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:admin,hospital_manager,ward_manager,doctor,nurse,receptionist', 'module:wards,inpatient'])->group(function () {
        Route::get('/wards', [WardController::class, 'index'])->name('wards.index');
        Route::get('/admissions/{id}/chart', [WardController::class, 'showChart'])->name('wards.chart');
        Route::get('/wards-handover', [WardController::class, 'handoverBoard'])->name('wards.handover');
    });

    Route::middleware(['role:admin,hospital_manager,ward_manager,nurse,doctor,receptionist', 'module:wards,inpatient'])->group(function () {
        Route::post('/wards/store', [WardController::class, 'storeWard'])->name('wards.store');
        Route::post('/wards/admit', [WardController::class, 'admitPatient'])->name('wards.admit');
    });

    Route::middleware(['role:admin,hospital_manager,ward_manager,nurse,doctor', 'module:wards,inpatient'])->group(function () {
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

    Route::middleware(['role:admin,hospital_manager,ward_manager,nurse', 'module:wards,inpatient'])->group(function () {
        Route::post('/inpatient-meds/{id}/administer', [WardController::class, 'logMedAdministration'])->name('wards.meds.administer');
    });

    Route::middleware(['role:admin,hospital_manager,ward_manager,nurse,doctor', 'module:wards,inpatient'])->group(function () {
        Route::get('/admissions/{id}/notes', fn ($id) => redirect()->route('wards.chart', $id));
        Route::get('/admissions/{id}/vitals', fn ($id) => redirect()->route('wards.chart', $id));
        Route::get('/admissions/{id}/medications', fn ($id) => redirect()->route('wards.chart', $id));
        Route::get('/admissions/{id}/nursing-care', fn ($id) => redirect()->route('wards.chart', $id));
        Route::get('/admissions/{id}/lab-requests', fn ($id) => redirect()->route('wards.chart', $id));
    });
});

require __DIR__.'/auth.php';
require __DIR__.'/manual.php';

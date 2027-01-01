# HMS Modernization Architectural Audit

**Date:** 2027-01-01  
**Workspace:** `c:\Users\TESTSYS\Documents\laravel\hospital-management-system`  
**Stack:** Laravel 12 (`^12.0`), PHP `8.4.29`, SQLite (`database/database.sqlite`), Vite + Tailwind CSS + Alpine.js  
**Git Status:** `git` binary is not installed in the current environment; existing uncommitted/backup files (`.bak`) were detected and left untouched to preserve history.

---

## 1. Current Architecture

- **Application Style:** Classic Laravel monolith with Blade views, Alpine.js client state (`$store.theme`, `$store.sidebar`), and role-gated web routes (`routes/web.php`).
- **Authentication & Security:**
  - Laravel Breeze auth (`routes/auth.php`).
  - Middleware aliases in `bootstrap/app.php`: `role` (`EnsureUserHasRole`), `active` (`EnsureAccountIsActive`), plus global `SecurityHeaders`.
  - Database-backed sessions supporting remote revocation in `AdminController` / `AdminOperationsController`.
- **Database Schema (SQLite):**
  - Core clinical tables: `patients`, `encounters`, `triages`, `consultations`, `lab_tests`, `lab_orders`, `prescriptions`, `inventories`, `inventory_logs`.
  - Inpatient tables: `wards`, `beds`, `admissions`, `inpatient_vitals`, `ward_round_notes`, `inpatient_medications`, `medication_administrations`, `nursing_assessments`, `inpatient_lab_requests`, `bed_movements`, `bed_cleaning_logs`.
  - Financial tables: `service_catalogues`, `patient_charges` (with `PreventHardDelete`), `invoices` (`encounter_id` nullable for OTC sales), `payments`, `receipts`, `cashier_sessions`, `financial_adjustments`.
  - Admin tables: `users` (`usertype` string role, `is_active`, `deactivated_at`, `last_login_at`), `admin_audit_logs`.
- **Current Data Baseline (preserved during modernization):**
  - `11` users (`admin@carl.ke` active, `admin@lifecare.ke` deactivated, `doctor@lifecare.ke`, `dr.kamau@lifecare.ke`, `nurse@lifecare.ke`, `nurse.mwende@lifecare.ke`, `lab@lifecare.ke`, `pharmacy@lifecare.ke`, `cashier@lifecare.ke`, `reception@lifecare.ke`, `patient@lifecare.ke`)
  - `17` patients, `20` encounters, `18` lab tests, `10` lab orders (`6` completed, `1` ordered, `1` processing, `2` sample_collected), `4` inpatient lab requests, `21` patient charges, `10` invoices, `9` payments, `28` inventory items, `56` service catalogue items, `4` wards, `18` beds, `7` admissions.
- **Automated Tests:** PHPUnit 11 (`php artisan test`) covering `HospitalWorkflowTest`, `AdminSuiteTest`, and Breeze auth tests.

---

## 2. Existing Functionality to Preserve

1. Full outpatient journey: Reception (`patients.*`) → Triage (`triage.*`) → Doctor Consultation (`doctor.*`) → Laboratory (`lab.*`) → Pharmacy (`pharmacy.*`) → Cashier Billing (`billing.*`) → EHR (`ehr.*`, `patients.history`).
2. Revenue protection controls: `PreventHardDelete` on `PatientCharge`, blind cashier shift counts (`CashierSessionService`), sequential receipts, two-man adjustment approvals (`FinancialAdjustment`), and mandatory charge reversal reasons (`RevenueControlController`).
3. Inpatient ward management: Bed board census, NEWS2-aligned early warning scoring (`InpatientVital::earlyWarning()`), MAR medication administration, nursing fluid balance, SOAP notes, bed transfers, cleaning turnaround logs, and SBAR shift handover.
4. Admin Suite v1: Staff lifecycle (soft deactivation + session revocation + FK-safe delete), Service Catalogue manager, Security & Active Sessions center, Executive Reports, and formula-safe CSV exports.
5. Light/Dark design system using Medical Blue (`#1976D2`), Teal (`#009688`), Soft Cyan (`#26C6DA`), Lucide SVG icons, and responsive collapsible sidebar.

---

## 3. Identified Weaknesses & Inconsistencies

### A. Laboratory & Billing Leakage (Critical)
1. **No database link between `lab_orders` and `patient_charges`:** Reconciliation relied on brittle `LIKE 'Lab:%'` string matching in `RevenueProtectionService`.
2. **Duplicate billing risk:** `LabController::store()` looped over `lab_test_ids` without a `DB::transaction()`, lock, or idempotency key. Double-submitting a form or retrying created duplicate `LabOrder` and `PatientCharge` rows.
3. **Unbilled inpatient labs:** `WardController::storeLabRequest()` created `inpatient_lab_requests` completely outside the billing ledger.
4. **SQLite enum lock-in on `lab_orders.status`:** Limited to `ordered`, `sample_collected`, `processing`, `completed`—no `requested`, `confirmed`, `sample_received`, `result_entered`, `validated`, `released`, `rejected`, or `cancelled`.
5. **No result governance:** No numeric/text distinction, no reference range evaluation, no abnormal/critical indicators, no validation/release separation, and no result amendment audit trail.
6. **Weak lab test catalogue:** `lab_tests` lacked `category`, `department`, `specimen_type`, `sample_requirements`, `reference_range`, `unit`, `turnaround_minutes`, panel metadata, and `is_active`.
7. **Collision-prone document numbers:** `BillingService::postCharge()` and `ChargeService` used `substr(uniqid(), -5)`.
8. **Silent/incomplete cancellation handling:** Cancelling a lab order had no reversal/credit/refund workflow.
9. **`patient_charges.encounter_id` non-nullable:** Prevented billing inpatient admissions that had no linked OPD encounter.

### B. Multi-Tenancy & Isolation (Critical)
1. **No `hospitals` table or `hospital_id` column** on any clinical, financial, or operational table.
2. **Single-hospital global queries** across all controllers (`Patient::`, `Encounter::`, `Invoice::`, `LabOrder::`, `Inventory::`, `Ward::`, `User::`, CSV exports, and API history).

### C. Administrative Role Confusion & SaaS Readiness (High)
1. Single `admin` role combined platform-level governance and daily hospital operations.
2. No `system_admin` (SaaS platform owner) or `hospital_manager` (tenant-scoped operations manager) roles.
3. No `lab_manager`, `ward_manager`, or `radiologist` roles.
4. No suite/module entitlement engine—every hospital saw the same modules with no backend route enforcement.

---

## 4. Proposed Implementation Architecture

1. **Multi-Hospital Tenancy (`hospitals`, `TenantContext`, `BelongsToHospital`, `ResolveTenantContext`):**
   - Safe additive migration creates `hospitals`, seeds default hospital `LIFE-HQ` (*LifeCare Flagship Hospital*) on the `large_hospital` suite, and backfills `hospital_id = 1` on **every existing record**.
   - Global Eloquent scope isolates all tenant queries automatically based on `Auth::user()->hospital_id`—never trusting browser-supplied `hospital_id`.
   - Non-`system_admin` users without a `hospital_id` fail closed (`WHERE 1 = 0`).
2. **Suite & Module Entitlement Engine (`suites`, `suite_modules`, `hospital_module_overrides`, `ModuleRegistry`, `ModuleEntitlementService`, `EnsureHospitalModuleEnabled`):**
   - Standard suites: `clinic`, `large_hospital`, and `custom` (admin-configurable).
   - Centralized module registry with dependency definitions (e.g., `pharmacy` → `registration` + `inventory`, `revenue_control` → `billing`, `nursing` → `inpatient`).
   - Backend middleware (`module:<key>`) enforces 403 on disabled modules; sidebar dynamically hides unentitled links.
3. **Role Separation:**
   - `system_admin`: Owns `/platform/*` (hospitals, suites, modules, platform audit logs, usage). Restricted from routine patient clinical records (least-privilege).
   - `hospital_manager` (and legacy `admin` scoped to its hospital): Manages own hospital's departments, staff (excluding `system_admin`), service catalogue, wards, revenue control, reports, and security/audit logs. Blocked from `/platform/*`.
   - Expanded healthcare worker roles: `lab_manager`, `ward_manager`, `radiologist`, plus existing `doctor`, `nurse`, `lab_tech`, `pharmacist`, `receptionist`, `cashier`, `patient`.
4. **Laboratory & Billing Engine (`LabWorkflowService`, `lab_order_events`, updated `lab_tests` / `lab_orders` / `patient_charges`):**
   - Full lifecycle with explicit state-machine validation, specimen rejection/recollection, cancellation, validation, release, and amendment audit log.
   - Atomic `DB::transaction()` + `lockForUpdate()` + DB `UNIQUE` index on `patient_charges.lab_order_id` + optional `idempotency_key`.
   - Catalogue price snapshot at charge time; emergency/credit workflow with explicit `billing_type`; reversal on cancellation (no hard deletes) and automatic refund adjustment request if already paid.
   - Inpatient lab orders integrated via `admission_id` and nullable `patient_charges.encounter_id`.
   - Exact `lab_order_id` reconciliation in `RevenueProtectionService::runLeakageAudit()`.
5. **Healthworker-Centred Dashboards & Navigation:**
   - Role-tailored dashboards/workbenches (Clinician, Nurse, Lab Tech/Manager, Pharmacist, Receptionist, Cashier, Ward Manager, Hospital Manager, System Admin).
   - Enhanced Laboratory Workbench with tabs for Pending Queue, Validation Queue, Completed/Released History, Rejected/Cancelled, and Lab Test Catalogue.

---

## 5. Database Changes Required

All changes are **backward-compatible migrations** preserving existing rows (zero `migrate:fresh`, `db:wipe`, or `truncate`):

1. `2027_01_01_000001_create_saas_tenancy_and_suites_tables.php`
   - Creates `suites`, `suite_modules`, `hospitals`, `hospital_module_overrides`, `departments`.
   - Adds `hospital_id` (nullable FK, indexed) to all tenant tables.
   - Seeds the 3 standard suites (`clinic`, `large_hospital`, `custom`), module mappings, and default hospital `LIFE-HQ`, backfilling all existing records to `LIFE-HQ`.
2. `2027_01_01_000002_upgrade_laboratory_and_billing_integrity.php`
   - Expands `lab_tests` with diagnostic metadata (`category`, `department`, `description`, `sample_requirements`, `reference_range`, `unit`, `turnaround_minutes`, `is_panel`, `panel_items`, `is_active`, `service_catalogue_id`).
   - Rebuilds `lab_orders` safely in SQLite to drop the restrictive status enum CHECK constraint and add workflow, validation, release, rejection, cancellation, result flagging, `admission_id`, `billing_status`, `patient_charge_id`, `idempotency_key`, and `order_number`.
   - Rebuilds `patient_charges` safely in SQLite to make `encounter_id` nullable (for inpatient-only admissions) and add `admission_id`, unique `lab_order_id`, `discount_amount`, `tax_amount`, `billing_type`, `waived_by`, `waived_at`, `waiver_reason`.
   - Creates `lab_order_events` immutable audit table.
   - Backfills existing `lab_orders` with `order_number` and matches existing unlinked `Lab:%` charges to their corresponding `lab_orders` safely inside the migration where unambiguous.

---

## 6. Security & Permission Considerations

- Tenant isolation enforced at both middleware (`ResolveTenantContext`) and Eloquent global scope (`BelongsToHospital`) levels—never trusting client-supplied `hospital_id`.
- `system_admin` cannot browse hospital patient records through clinical routes; platform overview exposes aggregate counts only.
- `hospital_manager` and `admin` cannot assign `system_admin`, cannot access `/platform/*`, cannot enable ungranted modules, and cannot view/export other hospitals' data.
- `module:<key>` middleware enforces suite entitlements server-side on direct URL and API access.
- Laboratory validation/release/amendment/waiver/cancellation permissions restricted to authorized roles (`lab_manager`, `hospital_manager`, `admin`).
- Financial adjustments maintain two-man rule and `PreventHardDelete`.

---

## 7. Implementation Sequence

1. **Stage 1:** Complete audit report (`docs/hms-modernization-audit.md`) — *Done*.
2. **Stage 2:** Create SaaS tenancy, suites, departments, and lab/billing integrity migrations + safely run `php artisan migrate --force`.
3. **Stage 3:** Implement `ModuleRegistry`, `ModuleEntitlementService`, `TenantContext`, `BelongsToHospital`, middleware (`ResolveTenantContext`, `EnsureHospitalModuleEnabled`), and `User` role helpers.
4. **Stage 4:** Implement `LabWorkflowService`, harden `BillingService`, `ChargeService`, `RevenueProtectionService`, upgrade `LabController`, `WardController` inpatient lab integration, and Lab Workbench Blade views.
5. **Stage 5:** Implement Platform Administration (`PlatformController`: hospitals, suites, module overrides, platform audit) and Hospital Manager enhancements (`departments`, hospital settings, tenant-scoped `AdminController` / `AdminOperationsController`).
6. **Stage 6:** Upgrade role-specific dashboards, `HomeController`, `sidebar.blade.php`, and ensure all module routes enforce both `role:` and `module:` middleware.
7. **Stage 7:** Add comprehensive automated tests (`LaboratoryBillingIntegrityTest`, `MultiTenancyIsolationTest`, `SuitesAndRoleSeparationTest`), run full PHPUnit suite, build Vite assets, and write remaining `docs/*.md` documentation.

# HMS Multi-Hospital SaaS Architecture

## Overview

This Laravel 12 application operates as a **multi-hospital, suite-driven Healthcare SaaS platform** built on a single codebase while preserving all existing clinical, inpatient, pharmacy, laboratory, billing, and EHR data.

## Core Layers

### 1. Tenant Isolation Layer
- **Table:** `hospitals` (`code`, `name`, `slug`, `facility_type`, `suite_id`, `billing_policy`, `is_active`, contact metadata).
- **Default Tenant:** Migration `2027_01_01_000001_create_saas_tenancy_and_suites_tables.php` creates `LIFE-HQ` (*LifeCare Flagship Hospital*) assigned to the `large_hospital` suite and backfills `hospital_id` on all existing rows across 23 tenant tables.
- **Request Context:** `App\Support\TenantContext` stores the active `hospital_id` strictly from `Auth::user()->hospital_id` via `App\Http\Middleware\ResolveTenantContext` (`tenant` alias). Browser-supplied `hospital_id` values are never trusted.
- **Fail-Closed Scoping:** `App\Traits\BelongsToHospital` applies a global Eloquent scope (`hospital`) on all clinical, inpatient, diagnostic, inventory, and financial models. Non-`system_admin` accounts without a `hospital_id` receive `WHERE 1 = 0`.
- **Hospital Suspension:** If a hospital has `is_active = false`, `ResolveTenantContext` logs out its users and redirects to login.
- **Staff & Session Isolation:** `AdminController` and `AdminOperationsController` scope `User` queries, session listings, revocations, and CSV exports by `Auth::user()->hospital_id`.

### 2. Suite & Module Entitlement Layer
- **Registry:** `App\Support\ModuleRegistry` (19 module definitions with category, description, icon, dependencies, and default suite memberships).
- **Database Tables:** `suites`, `suite_modules`, `hospital_module_overrides`.
- **Service:** `App\Services\ModuleEntitlementService` computes effective enabled modules (`suite_modules` + per-hospital overrides) and enforces dependency validation on save.
- **Enforcement:** `App\Http\Middleware\EnsureHospitalModuleEnabled` (`module:<key>` alias) returns `403 Forbidden` for direct URL/API access to disabled modules. Sidebar navigation (`resources/views/layouts/sidebar.blade.php`) mirrors backend entitlements.

### 3. Administrative Separation Layer
- **Platform Control Center (`/platform/*`):** Strictly `role:system_admin`. Managed by `App\Http\Controllers\PlatformController`.
- **Hospital Management (`/employees`, `/admin/*`, `/revenue-control`):** Tenant-scoped `role:admin,hospital_manager`. Managed by `AdminController`, `AdminOperationsController`, `DepartmentController`, and `RevenueControlController`.

### 4. Unified Laboratory & Billing Engine
- **Tables:** `lab_tests`, `lab_orders`, `lab_order_events`, `patient_charges`, `inpatient_lab_requests`.
- **Service:** `App\Services\LabWorkflowService` enforces explicit status transitions, atomic `DB::transaction()` + `lockForUpdate()` charge posting, unique DB constraint on `patient_charges.lab_order_id`, catalogue price snapshotting, validation/release permissions, specimen rejection/recollection, cancellation reversals, and refund adjustment creation.
- **Reconciliation:** `App\Services\RevenueProtectionService::runLeakageAudit()` checks exact `lab_order_id` linkage rather than fragile string matching.

## New Database Tables & Columns

| Table | Change | Purpose |
| --- | --- | --- |
| `suites` | New | Standard (`clinic`, `large_hospital`, `custom`) and custom SaaS suites |
| `suite_modules` | New | Many-to-many suite → module mappings |
| `hospitals` | New | Tenant registry with assigned suite and billing policy |
| `hospital_module_overrides` | New | Per-hospital enable/disable overrides |
| `departments` | New | Hospital-scoped departments and assigned heads |
| `lab_order_events` | New | Immutable audit trail for lab workflow, results, amendments, billing |
| `lab_tests` | Extended | Added `category`, `department`, `description`, `sample_requirements`, `reference_range`, `unit`, `turnaround_minutes`, `is_panel`, `panel_items`, `is_active`, `service_catalogue_id` |
| `lab_orders` | Rebuilt (SQLite safe) | Dropped enum CHECK constraint; added `order_number`, `admission_id`, `patient_id`, `priority`, `clinical_indication`, `billing_status`, `patient_charge_id`, `idempotency_key`, structured result fields, `flag`, timestamps/actors for all stages, `amendment_count` |
| `patient_charges` | Rebuilt (SQLite safe) | Made `encounter_id` nullable; added `admission_id`, **unique** `lab_order_id`, `discount_amount`, `tax_amount`, `billing_type`, `waived_by`, `waiver_reason`, `waived_at` |
| `inpatient_lab_requests` | Extended | Added nullable `lab_order_id` linking bedside requests to unified lab & billing |
| 23 existing tenant tables | Extended | Added indexed `hospital_id` backfilled to `LIFE-HQ` |

## Key Routes Added

- **Platform Admin (`role:system_admin`):**
  - `GET /platform` (`platform.dashboard`)
  - `GET/POST /platform/hospitals` (`platform.hospitals.index`, `platform.hospitals.store`)
  - `GET/PUT /platform/hospitals/{hospital}` (`platform.hospitals.show`, `platform.hospitals.update`)
  - `POST /platform/hospitals/{hospital}/toggle` (`platform.hospitals.toggle`)
  - `PUT /platform/hospitals/{hospital}/modules` (`platform.hospitals.modules`)
  - `GET/POST /platform/suites`, `PUT /platform/suites/{suite}`
  - `GET /platform/audit` (`platform.audit.index`)
- **Hospital Manager:**
  - `GET/POST /admin/departments`, `PUT /admin/departments/{department}`
  - `PUT /admin/hospital-settings` (`admin.settings.update`)
- **Laboratory:**
  - `POST /lab/order/{id}/sync-billing` (`lab.billing.sync`)
  - `POST /lab/tests`, `PUT /lab/tests/{test}`, `POST /lab/tests/{test}/toggle`

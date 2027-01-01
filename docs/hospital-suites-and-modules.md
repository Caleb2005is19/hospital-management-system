# Hospital Suites & Module Entitlements

## Standard Suites

| Suite Slug | Name | Intended Facility | Default Modules |
| --- | --- | --- | --- |
| `clinic` | **Clinic Suite** | Small clinics & health centres | `registration`, `outpatient`, `clinical_records`, `appointments`, `laboratory`, `pharmacy`, `inventory`, `billing`, `reports` |
| `large_hospital` | **Large Hospital Suite** | Medium/large referral hospitals | All 19 registered modules (incl. `wards`, `inpatient`, `nursing`, `revenue_control`, `departments`, `advanced_reports`, `emergency`, `radiology`, `theatre`, `insurance`) |
| `custom` | **Custom Suite** | Tailored facility bundles | Configurable via `/platform/suites` or per-hospital overrides at `/platform/hospitals/{id}` |

## Module Registry & Dependencies

All modules are centrally declared in `App\Support\ModuleRegistry`:

| Key | Name | Dependencies | Implemented |
| --- | --- | --- | --- |
| `registration` | Patient Registration & Intake | — | Yes |
| `outpatient` | Outpatient Department (OPD) | `registration` | Yes |
| `clinical_records` | Electronic Health Records (EHR) | `registration` | Yes |
| `appointments` | Appointments & Scheduling | `registration` | Yes |
| `laboratory` | Laboratory Diagnostics | `registration` | Yes |
| `pharmacy` | Pharmacy & Dispensing | `registration`, `inventory` | Yes |
| `inventory` | Inventory & Bin Cards | — | Yes |
| `billing` | Billing, Cashier & Receipts | `registration` | Yes |
| `revenue_control` | Revenue Control & Anti-Leakage | `billing` | Yes |
| `wards` | Wards & Bed Management | `registration` | Yes |
| `inpatient` | Inpatient Admissions & Charts | `registration`, `wards` | Yes |
| `nursing` | Nursing, MAR & Handover | `inpatient` | Yes |
| `departments` | Department Management | — | Yes |
| `reports` | Operational Reports & Exports | — | Yes |
| `advanced_reports` | Executive Analytics | `reports` | Yes |
| `emergency` | Emergency & A&E | `outpatient` | Yes |
| `radiology` | Radiology & Imaging | `registration` | Entitlement-ready |
| `theatre` | Operating Theatre | `inpatient` | Entitlement-ready |
| `insurance` | Insurance & Claims | `billing` | Entitlement-ready |

## Entitlement Resolution & Validation

1. `ModuleEntitlementService::enabledModules($hospital)` loads active suite modules from `suite_modules`.
2. Applies any per-hospital overrides from `hospital_module_overrides` (`is_enabled = true` grants, `false` revokes).
3. Saving a suite or override runs `ModuleRegistry::validateDependencies()`. Invalid combinations (e.g., enabling `pharmacy` without `inventory`, or `nursing` without `inpatient`) are rejected.
4. Backend routes enforce entitlements via `->middleware('module:<key>')` (`EnsureHospitalModuleEnabled`), returning `403 Forbidden` even if a user navigates directly by URL.
5. Switching a hospital's suite preserves all existing database records intact.

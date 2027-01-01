# Roles & Permissions Matrix

## Overview

The HMS enforces strict separation between **platform SaaS governance** (`system_admin`), **facility operational management** (`hospital_manager` / legacy `admin`), and **specialized healthcare worker roles**. Enforcement is implemented server-side via middleware (`role`, `active`, `tenant`, `module`), scoped queries, and service-layer permission checks.

## Role Definitions

| Role Key | Label | Scope | Primary Landing Page |
| --- | --- | --- | --- |
| `system_admin` | System Administrator | Platform-wide (no routine patient PHI access) | `/platform` |
| `hospital_manager` | Hospital Manager | Assigned hospital only | `/home` |
| `admin` | Hospital Admin (legacy) | Assigned hospital only (backward compatible) | `/home` |
| `doctor` | Clinician / Doctor | Assigned hospital | `/doctor/queue` |
| `nurse` | Nurse | Assigned hospital | `/triage` |
| `lab_manager` | Laboratory Manager / Technologist | Assigned hospital | `/lab/queue` |
| `lab_tech` | Laboratory Technician | Assigned hospital | `/lab/queue` |
| `pharmacist` | Pharmacist | Assigned hospital | `/pharmacy` |
| `radiologist` | Radiologist | Assigned hospital | `/home` |
| `ward_manager` | Ward Manager | Assigned hospital | `/wards` |
| `receptionist` | Receptionist | Assigned hospital | `/patients` |
| `cashier` | Cashier / Billing Officer | Assigned hospital | `/billing` |
| `patient` | Patient Portal User | Own appointments | `/home` |

## Strict Boundaries

### System Administrator (`system_admin`)
- **Allowed:** Register/edit/suspend hospitals, assign suites, configure custom module overrides, create/edit suites, view platform audit logs, view aggregate tenant counts.
- **Forbidden:** Direct access to `/patients`, `/lab/queue`, `/billing`, `/pharmacy`, `/wards`, `/triage`, `/doctor/queue`, and `/patient-records` (returns `403`).

### Hospital Manager (`hospital_manager` / `admin`)
- **Allowed (within own hospital & enabled suite modules):** Manage departments, hospital contact/billing policy settings, service catalogue, staff lifecycle (excluding `system_admin`), wards, revenue control, reports/CSV exports, and security/session logs.
- **Forbidden:** All `/platform/*` routes (`403`), creating `system_admin` accounts (validation rejection), enabling ungranted modules, accessing or modifying another hospital's staff, patients, labs, invoices, or sessions (`404`/`403`).

### Laboratory Governance
- **`lab_tech`:** Collect specimen, receive specimen, process, submit result (`result_entered`), reject specimen with reason, print report, view active queue and test catalogue.
- **`lab_manager` (and `hospital_manager`/`admin`):** Everything `lab_tech` can do **plus** validate results, release results, amend released/completed results (with audit trail), cancel orders, waive lab fees, and create/update/toggle lab tests & panels in the catalogue.

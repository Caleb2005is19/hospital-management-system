# Laboratory & Billing Integration Workflow

## Objective

Eliminate laboratory billing leakage at the architectural level while providing a structured diagnostic workflow for technicians, technologists, laboratory managers, clinicians, cashiers, and hospital managers.

## Lifecycle & Allowed Transitions

Managed authoritatively by `App\Services\LabWorkflowService`:

```
requested / ordered / pending
    → confirmed (auto-posts unique charge)
        → sample_collected
            → sample_received (optional fast-track to processing)
                → processing
                    → result_entered (auto-evaluates normal / low / high / critical)
                        → validated (lab_manager / hospital_manager / admin)
                            → released (returns OPD encounter to waiting_doctor)
                                → completed
```

### Exceptions
- **Specimen Rejection:** From `sample_collected`, `sample_received`, or `processing` → `rejected` (reason mandatory). Supports recollection (`rejected` → `sample_collected`).
- **Cancellation:** Before validation/release (or by `lab_manager`/`hospital_manager`/`admin` with reason >= 5 chars):
  - **Unpaid charge:** Reversed safely (`status = 'reversed'`, `reversed_by`, `reversal_reason`, `reversed_at`). Invoice total recalculated. Zero hard deletes.
  - **Already-paid charge:** Order marked `billing_status = 'refund_pending'` and a `FinancialAdjustment` (`type = 'refund'`, `approval_status = 'pending'`) is auto-created for two-man approval.
- **Result Amendment:** Authorized managers can amend `validated`/`released`/`completed` results back to `result_entered`; `amendment_count` increments and every edit is recorded in `lab_order_events`.

## Duplicate-Billing Prevention (Defense in Depth)

1. Optional request `idempotency_key` (UUID generated in the doctor consultation form) prevents double-click/retry duplicates from creating multiple `LabOrder` records.
2. `DB::transaction()` + `LabOrder::lockForUpdate()` inside `LabWorkflowService::ensureChargeForOrder()`.
3. Application-level check on `lab_order.patient_charge_id` and `patient_charges.lab_order_id`.
4. **Database `UNIQUE` constraint** on `patient_charges.lab_order_id` and `lab_orders.patient_charge_id`.
5. Price snapshot stored in `patient_charges.unit_price` at charge creation time—future catalogue edits never mutate historical bills.
6. Supports `standard`, `credit`, `emergency_unpaid`, and authorized `waived` billing types (zero untraceable free tests).

## Inpatient Integration

`WardController::storeLabRequest()` delegates to `LabWorkflowService::createOrderForAdmission()`. When the requested test matches an active catalogue test in `lab_tests`, a unified `LabOrder` and linked `PatientCharge` (referencing `admission_id` and nullable `encounter_id`) are created atomically.

## Leakage Audit & Remediation

`RevenueProtectionService::runLeakageAudit()` directly checks for non-cancelled `lab_orders` missing a linked active `patient_charge`. Legacy unbilled orders appear in the **Revenue Protection** console (`/revenue-control`) and **Laboratory Workbench** (`/lab/queue`) with a one-click **Post Missing Charge** action (`POST /lab/order/{id}/sync-billing`).

> **Note on existing data:** When migration `2027_01_01_000002` ran against `database/database.sqlite`, `4` existing `lab_orders` matched unambiguous `Lab:%` charges automatically and were linked; `6` legacy orders remain honestly flagged as unlinked until reviewed or backfilled via the Revenue Control hub.

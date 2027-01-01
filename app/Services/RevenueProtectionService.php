<?php

namespace App\Services;

use App\Models\CashierSession;
use App\Models\Encounter;
use App\Models\FinancialAdjustment;
use App\Models\InventoryLog;
use App\Models\LabOrder;
use App\Models\PatientCharge;

class RevenueProtectionService
{
    /**
     * Cross-check clinical volume against financial billing to flag revenue leakage.
     * Automatically respects the active hospital tenant scope.
     */
    public static function runLeakageAudit(): array
    {
        // 1. Exact Lab Order -> PatientCharge Reconciliation (no fragile string guessing)
        $billableLabOrders = LabOrder::where('status', '!=', 'cancelled')->count();
        $linkedActiveLabCharges = PatientCharge::whereNotNull('lab_order_id')
            ->where('status', '!=', 'reversed')
            ->count();
        $unbilledLabCount = LabOrder::where('status', '!=', 'cancelled')
            ->whereNotIn('billing_status', ['waived', 'reversed'])
            ->where(function ($q) {
                $q->whereNull('patient_charge_id')
                    ->orWhereDoesntHave('charge', fn ($cq) => $cq->where('status', '!=', 'reversed'));
            })
            ->count();
        $unbilledLabOrdersList = LabOrder::with(['labTest', 'encounter.patient', 'directPatient'])
            ->where('status', '!=', 'cancelled')
            ->whereNotIn('billing_status', ['waived', 'reversed'])
            ->where(function ($q) {
                $q->whereNull('patient_charge_id')
                    ->orWhereDoesntHave('charge', fn ($cq) => $cq->where('status', '!=', 'reversed'));
            })
            ->latest('id')
            ->take(10)
            ->get();

        // 2. Pharmacy Dispensing Reconciliation
        $pharmacyDispensedQty = (int) abs(
            InventoryLog::where('transaction_type', 'DISPENSE')->sum('quantity_change')
        );
        $pharmacyBilledQty = (int) PatientCharge::where('description', 'like', 'Pharmacy:%')
            ->where('status', '!=', 'reversed')
            ->sum('quantity');
        $unbilledPharmacyQty = max(0, $pharmacyDispensedQty - $pharmacyBilledQty);

        // 3. Consultations Reconciliation
        $totalEncounters = Encounter::whereIn('status', ['waiting_pharmacy', 'waiting_billing', 'discharged'])->count();
        $billedConsultations = PatientCharge::where('description', 'like', '%Consultation%')
            ->where('status', '!=', 'reversed')
            ->count();
        $unbilledConsults = max(0, $totalEncounters - $billedConsultations);

        // 4. Cashier Shift Variances
        $cashShortagesTotal = (float) abs(
            CashierSession::where('variance_cash', '<', 0)->sum('variance_cash')
        );

        // 5. Pending Two-Man Adjustments (Discounts, Refunds, Reversals)
        $pendingAdjustmentsCount = FinancialAdjustment::where('approval_status', 'pending')->count();

        return [
            'lab' => [
                'completed' => $billableLabOrders,
                'billed' => $linkedActiveLabCharges,
                'unmatched' => $unbilledLabCount,
                'status' => $unbilledLabCount === 0 ? 'CLEARED' : 'LEAKAGE_DETECTED',
                'unbilled_orders' => $unbilledLabOrdersList,
            ],
            'pharmacy' => [
                'dispensed_units' => $pharmacyDispensedQty,
                'billed_units' => $pharmacyBilledQty,
                'unmatched_units' => $unbilledPharmacyQty,
                'status' => $unbilledPharmacyQty === 0 ? 'CLEARED' : 'LEAKAGE_DETECTED',
            ],
            'consultations' => [
                'clinical_visits' => $totalEncounters,
                'billed' => $billedConsultations,
                'unmatched' => $unbilledConsults,
                'status' => $unbilledConsults === 0 ? 'CLEARED' : 'LEAKAGE_DETECTED',
            ],
            'cash_shortages' => $cashShortagesTotal,
            'pending_adjustments' => $pendingAdjustmentsCount,
        ];
    }
}

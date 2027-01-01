<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\PatientCharge;
use Illuminate\Support\Str;

class BillingService
{
    public static function generateChargeNumber(): string
    {
        return 'CHG-' . date('Ymd') . '-' . strtoupper(Str::random(6));
    }

    public static function generateInvoiceNumber(): string
    {
        return 'INV-' . date('Ymd') . '-' . strtoupper(Str::random(6));
    }

    /**
     * Post a charge and immediately sync the master invoice.
     */
    public static function postCharge(
        int $encounterId,
        int $patientId,
        string $description,
        int $quantity,
        float $unitPrice,
        ?int $inventoryId = null,
        ?int $serviceCatalogueId = null,
        int $userId = 1,
        ?int $labOrderId = null,
        ?int $admissionId = null,
        string $billingType = 'standard'
    ): PatientCharge {
        $total = $quantity * $unitPrice;

        $charge = PatientCharge::create([
            'charge_number'        => self::generateChargeNumber(),
            'encounter_id'         => $encounterId,
            'admission_id'         => $admissionId,
            'patient_id'           => $patientId,
            'inventory_id'         => $inventoryId,
            'service_catalogue_id' => $serviceCatalogueId,
            'lab_order_id'         => $labOrderId,
            'description'          => $description,
            'quantity'             => $quantity,
            'unit_price'           => $unitPrice,
            'total_price'          => $total,
            'billing_type'         => $billingType,
            'status'               => 'posted',
            'created_by'           => $userId,
        ]);

        self::syncInvoice($encounterId);

        return $charge;
    }

    /**
     * Recompute total balance, departmental subtotals, and invoice status.
     */
    public static function syncInvoice(int $encounterId): Invoice
    {
        $charges = PatientCharge::where('encounter_id', $encounterId)
            ->whereNotIn('status', ['reversed', 'waived'])
            ->get();

        $totalAmount = (float) $charges->sum('total_price');

        $consultationTotal = (float) $charges->filter(fn ($c) => str_contains(strtolower($c->description), 'consultation'))->sum('total_price');
        $labTotal = (float) $charges->filter(fn ($c) => $c->lab_order_id !== null || str_contains(strtolower($c->description), 'lab:') || str_contains(strtolower($c->description), 'lab investigation'))->sum('total_price');
        $pharmacyTotal = (float) $charges->filter(fn ($c) => str_contains(strtolower($c->description), 'pharmacy') || ! empty($c->inventory_id))->sum('total_price');

        $invoice = Invoice::firstOrCreate(
            ['encounter_id' => $encounterId],
            [
                'invoice_number' => self::generateInvoiceNumber(),
                'status'         => 'unpaid',
                'amount_paid'    => 0.00,
                'total_amount'   => 0.00,
            ]
        );

        $paid = (float) $invoice->amount_paid;
        $status = $invoice->status;
        if ($totalAmount <= 0 && $paid <= 0) {
            $status = 'paid';
        } elseif ($paid >= $totalAmount && $totalAmount > 0) {
            $status = 'paid';
        } elseif ($paid > 0 && $paid < $totalAmount) {
            $status = 'partially_paid';
        } elseif ($totalAmount > 0 && $paid == 0.0) {
            $status = 'unpaid';
        }

        $invoice->update([
            'total_amount'     => $totalAmount,
            'consultation_fee' => $consultationTotal,
            'lab_total'        => $labTotal,
            'pharmacy_total'   => $pharmacyTotal,
            'status'           => $status,
        ]);

        // Keep linked lab_orders billing_status in sync when paid
        if ($status === 'paid') {
            LabOrder::where('encounter_id', $encounterId)
                ->whereIn('billing_status', ['charged', 'credit'])
                ->update(['billing_status' => 'paid']);
        }

        return $invoice;
    }

    /**
     * Validate if an encounter is financially clear for final clinical discharge.
     */
    public static function canDischarge(int $encounterId): bool
    {
        $invoice = Invoice::where('encounter_id', $encounterId)->first();
        if (! $invoice) {
            $hasCharges = PatientCharge::where('encounter_id', $encounterId)
                ->whereNotIn('status', ['reversed', 'waived'])
                ->exists();

            return ! $hasCharges;
        }

        return $invoice->status === 'paid' || (float) $invoice->total_amount == 0.0;
    }
}

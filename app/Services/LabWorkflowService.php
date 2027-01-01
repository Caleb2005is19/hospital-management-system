<?php

namespace App\Services;

use App\Models\Admission;
use App\Models\Encounter;
use App\Models\FinancialAdjustment;
use App\Models\InpatientLabRequest;
use App\Models\LabOrder;
use App\Models\LabOrderEvent;
use App\Models\LabTest;
use App\Models\PatientCharge;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Authoritative service for Laboratory order lifecycle, atomic billing integration,
 * duplicate charge prevention, result validation/release, and audit logging.
 */
class LabWorkflowService
{
    /**
     * Explicit workflow transition map preventing stage skipping.
     *
     * @var array<string, list<string>>
     */
    public const ALLOWED_TRANSITIONS = [
        'requested' => ['confirmed', 'ordered', 'sample_collected', 'cancelled'],
        'ordered' => ['confirmed', 'sample_collected', 'cancelled'],
        'pending' => ['confirmed', 'sample_collected', 'cancelled'],
        'confirmed' => ['sample_collected', 'cancelled'],
        'sample_collected' => ['sample_received', 'processing', 'rejected', 'cancelled'],
        'sample_received' => ['processing', 'rejected', 'cancelled'],
        'processing' => ['result_entered', 'completed', 'rejected', 'cancelled'],
        'result_entered' => ['validated', 'released', 'completed', 'result_entered', 'rejected', 'cancelled'],
        'validated' => ['released', 'completed', 'result_entered'],
        'released' => ['completed', 'result_entered'],
        'completed' => ['result_entered'], // amendment by authorized validator only
        'rejected' => ['sample_collected', 'cancelled'], // recollection or cancel
        'cancelled' => [],
    ];

    public const VALIDATOR_ROLES = ['lab_manager', 'hospital_manager', 'admin'];

    public const LAB_STAFF_ROLES = ['lab_tech', 'lab_manager', 'hospital_manager', 'admin'];

    public const STATUS_LABELS = [
        'requested' => 'Requested',
        'ordered' => 'Ordered',
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'sample_collected' => 'Sample Collected',
        'sample_received' => 'Sample Received',
        'processing' => 'Processing',
        'result_entered' => 'Awaiting Validation',
        'validated' => 'Validated',
        'released' => 'Released',
        'completed' => 'Completed',
        'rejected' => 'Rejected (Recollect)',
        'cancelled' => 'Cancelled',
    ];

    /**
     * Create one or more billable lab orders atomically with idempotent charge posting.
     *
     * @param  list<int>  $labTestIds
     * @return list<LabOrder>
     */
    public function createOrdersForEncounter(
        Encounter $encounter,
        array $labTestIds,
        User $actor,
        string $priority = 'routine',
        ?string $clinicalIndication = null,
        ?string $idempotencyPrefix = null,
        string $billingType = 'standard',
        ?string $waiverReason = null
    ): array {
        if (! in_array($priority, ['routine', 'urgent', 'stat'], true)) {
            $priority = 'routine';
        }

        if (! in_array($billingType, ['standard', 'credit', 'emergency_unpaid', 'waived'], true)) {
            $billingType = 'standard';
        }

        if ($billingType === 'waived' && ! $actor->hasAnyRole(self::VALIDATOR_ROLES)) {
            throw new RuntimeException('Only a Laboratory Manager or Hospital Manager can waive lab charges.');
        }

        $testIds = array_values(array_unique(array_map('intval', $labTestIds)));
        if (empty($testIds)) {
            throw new InvalidArgumentException('Select at least one laboratory investigation.');
        }

        return DB::transaction(function () use ($encounter, $testIds, $actor, $priority, $clinicalIndication, $idempotencyPrefix, $billingType, $waiverReason) {
            $created = [];

            foreach ($testIds as $testId) {
                $test = LabTest::whereKey($testId)->firstOrFail();

                if (isset($test->is_active) && ! $test->is_active) {
                    throw new RuntimeException("Laboratory test \"{$test->name}\" is currently inactive and cannot be ordered.");
                }

                $idemKey = $idempotencyPrefix ? substr($idempotencyPrefix . ':' . $encounter->id . ':' . $test->id, 0, 100) : null;

                if ($idemKey) {
                    $existing = LabOrder::where('idempotency_key', $idemKey)->first();
                    if ($existing) {
                        $this->ensureChargeForOrder($existing, $actor, $billingType, $waiverReason);
                        $created[] = $existing;
                        continue;
                    }
                }

                $order = LabOrder::create([
                    'hospital_id' => $encounter->hospital_id ?? $actor->hospital_id,
                    'order_number' => $this->generateOrderNumber(),
                    'encounter_id' => $encounter->id,
                    'admission_id' => null,
                    'patient_id' => $encounter->patient_id,
                    'lab_test_id' => $test->id,
                    'doctor_id' => $actor->id,
                    'status' => 'confirmed',
                    'priority' => $priority,
                    'clinical_indication' => $clinicalIndication,
                    'specimen_type' => $test->sample_type ?? null,
                    'result_unit' => $test->unit ?? null,
                    'reference_range' => $test->reference_range ?? null,
                    'billing_status' => 'unbilled',
                    'idempotency_key' => $idemKey,
                    'confirmed_by' => $actor->id,
                    'confirmed_at' => now(),
                ]);

                $this->logEvent($order, $actor, 'ordered', null, 'confirmed', "Ordered {$test->name} ({$priority}).", [
                    'priority' => $priority,
                    'clinical_indication' => $clinicalIndication,
                ]);

                $this->ensureChargeForOrder($order, $actor, $billingType, $waiverReason);
                $created[] = $order->fresh();
            }

            if ($encounter->status !== 'admitted') {
                $encounter->update(['status' => 'waiting_lab']);
            }

            return $created;
        });
    }

    /**
     * Create a unified billable lab order from an inpatient admission chart.
     */
    public function createOrderForAdmission(
        Admission $admission,
        string $testName,
        User $actor,
        string $priority = 'routine',
        ?string $clinicalNotes = null,
        ?int $labTestId = null
    ): InpatientLabRequest {
        return DB::transaction(function () use ($admission, $testName, $actor, $priority, $clinicalNotes, $labTestId) {
            $matchedTest = $labTestId
                ? LabTest::whereKey($labTestId)->first()
                : LabTest::whereRaw('LOWER(name) = ?', [strtolower(trim($testName))])
                    ->orWhere('code', trim($testName))
                    ->first();

            $labOrderId = null;

            if ($matchedTest) {
                $linkedEncounterId = null;
                if (isset($admission->encounter_id) && $admission->encounter_id) {
                    $linkedEncounterId = (int) $admission->encounter_id;
                }

                $order = LabOrder::create([
                    'hospital_id' => $admission->hospital_id ?? $actor->hospital_id,
                    'order_number' => $this->generateOrderNumber(),
                    'encounter_id' => $linkedEncounterId,
                    'admission_id' => $admission->id,
                    'patient_id' => $admission->patient_id,
                    'lab_test_id' => $matchedTest->id,
                    'doctor_id' => $actor->id,
                    'status' => 'confirmed',
                    'priority' => $priority,
                    'clinical_indication' => $clinicalNotes,
                    'specimen_type' => $matchedTest->sample_type ?? null,
                    'result_unit' => $matchedTest->unit ?? null,
                    'reference_range' => $matchedTest->reference_range ?? null,
                    'billing_status' => 'unbilled',
                    'confirmed_by' => $actor->id,
                    'confirmed_at' => now(),
                ]);

                $this->logEvent($order, $actor, 'ordered', null, 'confirmed', "Inpatient {$priority} request: {$matchedTest->name}.", [
                    'admission_id' => $admission->id,
                ]);

                $this->ensureChargeForOrder($order, $actor, 'standard');
                $labOrderId = $order->id;
            }

            return InpatientLabRequest::create([
                'hospital_id' => $admission->hospital_id ?? $actor->hospital_id,
                'admission_id' => $admission->id,
                'lab_order_id' => $labOrderId,
                'ordered_by' => $actor->id,
                'test_name' => $matchedTest?->name ?? $testName,
                'priority' => $priority,
                'status' => 'pending',
                'clinical_notes' => $clinicalNotes,
                'ordered_at' => now(),
            ]);
        });
    }

    /**
     * Atomically and idempotently ensure exactly one billing charge exists for a lab order.
     */
    public function ensureChargeForOrder(
        LabOrder $order,
        ?User $actor = null,
        string $billingType = 'standard',
        ?string $waiverReason = null
    ): ?PatientCharge {
        return DB::transaction(function () use ($order, $actor, $billingType, $waiverReason) {
            /** @var LabOrder $locked */
            $locked = LabOrder::lockForUpdate()->with(['labTest', 'encounter'])->findOrFail($order->id);

            // Idempotency guard #1: already linked via order
            if ($locked->patient_charge_id) {
                return PatientCharge::find($locked->patient_charge_id);
            }

            // Idempotency guard #2: existing charge linked via lab_order_id
            $existing = PatientCharge::where('lab_order_id', $locked->id)->first();
            if ($existing) {
                $locked->update([
                    'patient_charge_id' => $existing->id,
                    'billing_status' => $existing->status === 'reversed'
                        ? 'reversed'
                        : ($existing->status === 'waived' ? 'waived' : ($existing->status === 'paid' ? 'paid' : 'charged')),
                ]);

                return $existing;
            }

            $test = $locked->labTest;
            $patientId = $locked->patient_id ?? $locked->encounter?->patient_id;
            if (! $patientId) {
                throw new RuntimeException("Cannot bill lab order {$locked->order_number}: patient is missing.");
            }

            $snapshotPrice = (float) ($test?->price ?? 0.00);
            if ($snapshotPrice <= 0 && $test?->service_catalogue_id) {
                $snapshotPrice = (float) (DB::table('service_catalogues')
                    ->where('id', $test->service_catalogue_id)
                    ->value('unit_price') ?? 0.00);
            }

            $testName = $test?->name ?? 'Lab Investigation';
            $isWaived = ($billingType === 'waived');

            try {
                $charge = PatientCharge::create([
                    'hospital_id' => $locked->hospital_id ?? $actor?->hospital_id,
                    'charge_number' => BillingService::generateChargeNumber(),
                    'encounter_id' => $locked->encounter_id,
                    'admission_id' => $locked->admission_id,
                    'patient_id' => (int) $patientId,
                    'service_catalogue_id' => $test?->service_catalogue_id,
                    'inventory_id' => null,
                    'lab_order_id' => $locked->id,
                    'description' => 'Lab: ' . $testName,
                    'quantity' => 1,
                    'unit_price' => $snapshotPrice,
                    'discount_amount' => $isWaived ? $snapshotPrice : 0.00,
                    'tax_amount' => 0.00,
                    'total_price' => $isWaived ? 0.00 : $snapshotPrice,
                    'billing_type' => $billingType,
                    'status' => $isWaived ? 'waived' : 'posted',
                    'created_by' => $actor?->id,
                    'waived_by' => $isWaived ? $actor?->id : null,
                    'waiver_reason' => $isWaived ? ($waiverReason ?: 'Authorized lab fee waiver') : null,
                    'waived_at' => $isWaived ? now() : null,
                ]);
            } catch (QueryException $e) {
                // Concurrent tab hit the DB UNIQUE constraint on lab_order_id — return existing safely.
                $existing = PatientCharge::where('lab_order_id', $locked->id)->first();
                if ($existing) {
                    $locked->update(['patient_charge_id' => $existing->id]);

                    return $existing;
                }
                throw $e;
            }

            $billingStatus = match ($billingType) {
                'waived' => 'waived',
                'credit', 'emergency_unpaid' => 'credit',
                default => 'charged',
            };

            $locked->update([
                'patient_charge_id' => $charge->id,
                'billing_status' => $billingStatus,
            ]);

            if ($locked->encounter_id) {
                BillingService::syncInvoice((int) $locked->encounter_id);
            }

            $this->logEvent(
                $locked,
                $actor,
                $isWaived ? 'waived' : 'billed',
                $locked->status,
                $locked->status,
                $isWaived
                    ? "Charge {$charge->charge_number} waived (snapshot price KES " . number_format($snapshotPrice, 2) . ').'
                    : "Posted charge {$charge->charge_number} for KES " . number_format($snapshotPrice, 2) . " ({$billingType}).",
                ['charge_id' => $charge->id, 'charge_number' => $charge->charge_number, 'unit_price' => $snapshotPrice, 'billing_type' => $billingType]
            );

            return $charge;
        });
    }

    /**
     * Transition a lab order cleanly through validated workflow stages with audit trail.
     *
     * @param  array<string, mixed>  $payload
     */
    public function transition(LabOrder $order, string $nextStatus, User $actor, array $payload = []): LabOrder
    {
        return DB::transaction(function () use ($order, $nextStatus, $actor, $payload) {
            /** @var LabOrder $locked */
            $locked = LabOrder::lockForUpdate()->with(['encounter', 'labTest'])->findOrFail($order->id);
            $fromStatus = (string) $locked->status;

            // Idempotent no-op if confirming/collecting same status without result amendment
            if ($fromStatus === $nextStatus && ! in_array($nextStatus, ['result_entered'], true)) {
                return $locked;
            }

            $allowed = self::ALLOWED_TRANSITIONS[$fromStatus] ?? [];
            if (! in_array($nextStatus, $allowed, true)) {
                throw new RuntimeException(
                    'Invalid transition from "' . (self::STATUS_LABELS[$fromStatus] ?? $fromStatus) . '" to "' . (self::STATUS_LABELS[$nextStatus] ?? $nextStatus) . '".'
                );
            }

            // Validation/release/amendment permission enforcement
            if (in_array($nextStatus, ['validated', 'released'], true) && ! $actor->hasAnyRole(self::VALIDATOR_ROLES)) {
                throw new RuntimeException('Only a Laboratory Manager or Hospital Manager can validate or release results.');
            }

            if ($nextStatus === 'completed' && $fromStatus !== 'released' && ! $actor->hasAnyRole(self::VALIDATOR_ROLES)) {
                throw new RuntimeException('Lab Technicians must submit results for validation before marking an order completed.');
            }

            $isAmendment = in_array($fromStatus, ['result_entered', 'validated', 'released', 'completed'], true)
                && $nextStatus === 'result_entered';

            if ($isAmendment && in_array($fromStatus, ['validated', 'released', 'completed'], true) && ! $actor->hasAnyRole(self::VALIDATOR_ROLES)) {
                throw new RuntimeException('Only a Laboratory Manager or Hospital Manager can amend validated/released results.');
            }

            // Cancellation check
            if ($nextStatus === 'cancelled') {
                return $this->cancelOrder($locked, $actor, (string) ($payload['cancellation_reason'] ?? $payload['remarks'] ?? 'Cancelled by authorized staff'));
            }

            // Rejection requires reason
            if ($nextStatus === 'rejected') {
                $reason = trim((string) ($payload['rejection_reason'] ?? $payload['remarks'] ?? ''));
                if ($reason === '') {
                    throw new InvalidArgumentException('A rejection reason is required when rejecting a specimen.');
                }
            }

            // Ensure billing charge exists before sample processing if order was legacy/unbilled
            if (in_array($nextStatus, ['confirmed', 'sample_collected', 'sample_received', 'processing'], true) && ! $locked->patient_charge_id) {
                $this->ensureChargeForOrder($locked, $actor, 'standard');
                $locked->refresh();
            }

            $updates = [
                'status' => $nextStatus,
                'technician_id' => $locked->technician_id ?? $actor->id,
            ];

            if (array_key_exists('remarks', $payload) && $payload['remarks'] !== null) {
                $updates['remarks'] = $payload['remarks'];
            }

            if ($nextStatus === 'confirmed') {
                $updates['confirmed_by'] = $actor->id;
                $updates['confirmed_at'] = now();
            } elseif ($nextStatus === 'sample_collected') {
                $updates['collected_by'] = $actor->id;
                $updates['collected_at'] = now();
                $updates['rejection_reason'] = null;
            } elseif ($nextStatus === 'sample_received') {
                $updates['received_by'] = $actor->id;
                $updates['received_at'] = now();
            } elseif ($nextStatus === 'processing') {
                $updates['processed_by'] = $actor->id;
                $updates['processed_at'] = now();
            } elseif ($nextStatus === 'rejected') {
                $updates['rejection_reason'] = trim((string) ($payload['rejection_reason'] ?? $payload['remarks']));
            } elseif ($nextStatus === 'validated') {
                $updates['validated_by'] = $actor->id;
                $updates['validated_at'] = now();
            } elseif ($nextStatus === 'released') {
                $updates['validated_by'] = $locked->validated_by ?? $actor->id;
                $updates['validated_at'] = $locked->validated_at ?? now();
                $updates['released_by'] = $actor->id;
                $updates['released_at'] = now();
            } elseif ($nextStatus === 'completed') {
                $updates['validated_by'] = $locked->validated_by ?? $actor->id;
                $updates['validated_at'] = $locked->validated_at ?? now();
                $updates['released_by'] = $locked->released_by ?? $actor->id;
                $updates['released_at'] = $locked->released_at ?? now();
            }

            // Capture result details if provided
            if (array_key_exists('result', $payload) || array_key_exists('result_value', $payload)) {
                $resultType = $payload['result_type'] ?? $locked->result_type ?? 'text';
                $resultValue = $payload['result_value'] ?? $payload['result'] ?? $locked->result_value;
                $resultText = $payload['result'] ?? $resultValue ?? $locked->result;
                $unit = $payload['result_unit'] ?? $locked->result_unit ?? $locked->labTest?->unit;
                $refRange = $payload['reference_range'] ?? $locked->reference_range ?? $locked->labTest?->reference_range;
                $flag = $payload['flag'] ?? $this->evaluateFlag($resultType, (string) $resultValue, $refRange);

                $updates['result_type'] = $resultType;
                $updates['result_value'] = $resultValue;
                $updates['result'] = $resultText;
                $updates['result_unit'] = $unit;
                $updates['reference_range'] = $refRange;
                $updates['flag'] = $flag ?: 'normal';

                if ($isAmendment) {
                    $updates['amendment_count'] = ((int) $locked->amendment_count) + 1;
                }
            }

            $locked->update($updates);

            $eventType = match (true) {
                $isAmendment => 'result_amended',
                $fromStatus === 'rejected' && $nextStatus === 'sample_collected' => 'recollected',
                default => $nextStatus,
            };

            $this->logEvent(
                $locked,
                $actor,
                $eventType,
                $fromStatus,
                $nextStatus,
                $payload['remarks'] ?? $payload['rejection_reason'] ?? "Status changed to " . (self::STATUS_LABELS[$nextStatus] ?? $nextStatus),
                array_filter([
                    'result' => $updates['result'] ?? null,
                    'flag' => $updates['flag'] ?? null,
                    'amendment_count' => $updates['amendment_count'] ?? null,
                ], fn ($v) => $v !== null)
            );

            // Auto-return outpatient encounter to doctor once all active orders are released/completed/cancelled
            if ($locked->encounter_id && in_array($nextStatus, ['released', 'completed'], true)) {
                $openCount = LabOrder::where('encounter_id', $locked->encounter_id)
                    ->whereNotIn('status', ['released', 'completed', 'cancelled'])
                    ->count();

                if ($openCount === 0 && $locked->encounter && $locked->encounter->status === 'waiting_lab') {
                    $locked->encounter->update(['status' => 'waiting_doctor']);
                }
            }

            return $locked->fresh();
        });
    }

    /**
     * Cancel a lab order and safely reverse any unpaid charge (or request refund if already paid).
     */
    public function cancelOrder(LabOrder $order, User $actor, string $reason): LabOrder
    {
        $reason = trim($reason);
        if (strlen($reason) < 5) {
            throw new InvalidArgumentException('Please provide a clear cancellation reason (at least 5 characters).');
        }

        if (in_array($order->status, ['validated', 'released', 'completed'], true) && ! $actor->hasAnyRole(self::VALIDATOR_ROLES)) {
            throw new RuntimeException('Completed or released lab orders cannot be cancelled by this role.');
        }

        $fromStatus = $order->status;
        $order->update([
            'status' => 'cancelled',
            'cancellation_reason' => $reason,
            'cancelled_by' => $actor->id,
            'cancelled_at' => now(),
        ]);

        if ($order->patient_charge_id) {
            $charge = PatientCharge::lockForUpdate()->find($order->patient_charge_id);
            if ($charge && $charge->status !== 'reversed') {
                if ($charge->status === 'paid') {
                    // Never silently delete/reverse settled money: raise a two-man refund request.
                    $order->update(['billing_status' => 'refund_pending']);
                    $invoice = $order->encounter_id
                        ? \App\Models\Invoice::where('encounter_id', $order->encounter_id)->first()
                        : null;

                    if ($invoice) {
                        FinancialAdjustment::create([
                            'hospital_id' => $order->hospital_id,
                            'adjustment_number' => 'ADJ-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
                            'type' => 'refund',
                            'invoice_id' => $invoice->id,
                            'amount' => $charge->total_price,
                            'requested_by' => $actor->id,
                            'approval_status' => 'pending',
                            'reason' => "Auto-generated refund request for cancelled lab order {$order->order_number}: {$reason}",
                        ]);
                    }
                } else {
                    $charge->update([
                        'status' => 'reversed',
                        'reversed_by' => $actor->id,
                        'reversal_reason' => "Lab order {$order->order_number} cancelled: {$reason}",
                        'reversed_at' => now(),
                    ]);
                    $order->update(['billing_status' => 'reversed']);

                    if ($order->encounter_id) {
                        BillingService::syncInvoice((int) $order->encounter_id);
                    }
                }
            }
        }

        $this->logEvent($order, $actor, 'cancelled', $fromStatus, 'cancelled', $reason);

        return $order->fresh();
    }

    /**
     * Evaluate abnormal/critical flags for numeric results against a "min-max" reference range.
     */
    public function evaluateFlag(string $resultType, string $rawValue, ?string $referenceRange): ?string
    {
        if ($resultType !== 'numeric' || ! $referenceRange) {
            return null;
        }

        $value = trim($rawValue);
        if (! is_numeric($value)) {
            return null;
        }

        if (preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*[-–to]+\s*(-?\d+(?:\.\d+)?)\s*$/i', $referenceRange, $m)) {
            $num = (float) $value;
            $low = (float) $m[1];
            $high = (float) $m[2];
            $span = max(0.0001, $high - $low);

            if ($num < ($low - 0.5 * $span) || $num > ($high + 0.5 * $span)) {
                return 'critical';
            }
            if ($num < $low) {
                return 'low';
            }
            if ($num > $high) {
                return 'high';
            }

            return 'normal';
        }

        return null;
    }

    public function generateOrderNumber(): string
    {
        return 'LO-' . date('Ymd') . '-' . strtoupper(Str::random(6));
    }

    public function logEvent(
        LabOrder $order,
        ?User $actor,
        string $eventType,
        ?string $fromStatus,
        ?string $toStatus,
        ?string $notes = null,
        array $meta = []
    ): LabOrderEvent {
        return LabOrderEvent::create([
            'hospital_id' => $order->hospital_id ?? $actor?->hospital_id,
            'lab_order_id' => $order->id,
            'user_id' => $actor?->id,
            'event_type' => $eventType,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'notes' => $notes,
            'meta' => empty($meta) ? null : $meta,
            'created_at' => now(),
        ]);
    }
}

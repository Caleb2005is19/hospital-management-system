<?php

namespace App\Models;

use App\Services\LabWorkflowService;
use App\Traits\BelongsToHospital;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabOrder extends Model
{
    use HasFactory, BelongsToHospital;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'collected_at' => 'datetime',
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
            'validated_at' => 'datetime',
            'released_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'amendment_count' => 'integer',
        ];
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function directPatient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function patient()
    {
        return $this->hasOneThrough(Patient::class, Encounter::class, 'id', 'id', 'encounter_id', 'patient_id');
    }

    public function resolvedPatient(): ?Patient
    {
        return $this->directPatient ?? $this->encounter?->patient ?? $this->admission?->patient;
    }

    public function labTest(): BelongsTo
    {
        return $this->belongsTo(LabTest::class, 'lab_test_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function releaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    public function charge(): BelongsTo
    {
        return $this->belongsTo(PatientCharge::class, 'patient_charge_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(LabOrderEvent::class)->orderByDesc('id');
    }

    public function statusLabel(): string
    {
        return LabWorkflowService::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function isAbnormal(): bool
    {
        return in_array($this->flag, ['low', 'high', 'abnormal', 'critical'], true);
    }

    public function isCritical(): bool
    {
        return $this->flag === 'critical';
    }
}

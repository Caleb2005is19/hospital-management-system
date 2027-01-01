<?php

namespace App\Models;

use App\Traits\BelongsToHospital;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Admission extends Model
{
    use HasFactory, BelongsToHospital;

    protected $fillable = [
        'hospital_id',
        'admission_number',
        'patient_id',
        'bed_id',
        'doctor_id',
        'nurse_in_charge_id',
        'encounter_id',
        'admission_date',
        'discharge_date',
        'cleared_billing_at',
        'admission_type',
        'admission_reason',
        'discharge_notes',
        'status',
    ];

    protected $casts = [
        'admission_date' => 'datetime',
        'discharge_date' => 'datetime',
        'cleared_billing_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function bed()
    {
        return $this->belongsTo(Bed::class);
    }

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function nurseInCharge()
    {
        return $this->belongsTo(User::class, 'nurse_in_charge_id');
    }

    public function vitals()
    {
        return $this->hasMany(InpatientVital::class)->orderBy('recorded_at', 'desc');
    }

    public function latestVital()
    {
        return $this->hasOne(InpatientVital::class)->latestOfMany('recorded_at');
    }

    public function lengthOfStayLabel(): string
    {
        if (! $this->admission_date) {
            return '—';
        }

        $end = $this->discharge_date ?? now();
        $hours = max(0, (int) $this->admission_date->diffInHours($end));

        if ($hours < 24) {
            return $hours === 0 ? '<1 hr' : "{$hours} hr" . ($hours === 1 ? '' : 's');
        }

        $days = max(1, (int) $this->admission_date->diffInDays($end));

        return "Day {$days}";
    }

    public function wardNotes()
    {
        return $this->hasMany(WardRoundNote::class)->orderBy('rounded_at', 'desc');
    }

    public function medications()
    {
        return $this->hasMany(InpatientMedication::class)->orderBy('created_at', 'desc');
    }

    public function bedMovements()
    {
        return $this->hasMany(BedMovement::class)->orderBy('moved_at', 'desc');
    }

    public function labRequests()
    {
        return $this->hasMany(InpatientLabRequest::class)->orderBy("ordered_at", "desc");
    }

    public function nursingAssessments()
    {
        return $this->hasMany(NursingAssessment::class)->orderBy('assessed_at', 'desc');
    }

    public function ward()
    {
        return $this->belongsTo(Ward::class);
    }
}

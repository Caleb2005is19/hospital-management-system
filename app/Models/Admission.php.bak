<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Admission extends Model
{
    use HasFactory;

    protected $fillable = [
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
}

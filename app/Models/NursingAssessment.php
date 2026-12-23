<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NursingAssessment extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'admission_id',
        'nurse_id',
        'fall_risk_score',
        'pressure_ulcer_score',
        'fluid_intake_ml',
        'fluid_output_ml',
        'nursing_care_plan',
        'shift_handover_notes',
        'assessed_at',
    ];

    protected $casts = [
        'assessed_at' => 'datetime',
    ];

    public function nurse()
    {
        return $this->belongsTo(User::class, 'nurse_id');
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }
}

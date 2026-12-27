<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InpatientMedication extends Model
{
    use HasFactory;

    protected $fillable = [
        'admission_id',
        'prescribed_by',
        'drug_name',
        'dosage',
        'route',
        'frequency',
        'start_time',
        'end_time',
        'status',
        'special_instructions',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];

    public function prescriber()
    {
        return $this->belongsTo(User::class, 'prescribed_by');
    }

    public function administrations()
    {
        return $this->hasMany(MedicationAdministration::class, 'inpatient_medication_id')
            ->latest('scheduled_time');
    }

    public function latestAdministration()
    {
        return $this->hasOne(MedicationAdministration::class, 'inpatient_medication_id')
            ->latestOfMany('scheduled_time');
    }
}

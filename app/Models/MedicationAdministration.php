<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MedicationAdministration extends Model
{
    use HasFactory;

    protected $fillable = [
        'inpatient_medication_id',
        'nurse_id',
        'scheduled_time',
        'administered_time',
        'status',
        'omission_reason',
    ];

    protected $casts = [
        'scheduled_time' => 'datetime',
        'administered_time' => 'datetime',
    ];

    public function medication()
    {
        return $this->belongsTo(InpatientMedication::class, 'inpatient_medication_id');
    }

    public function nurse()
    {
        return $this->belongsTo(User::class, 'nurse_id');
    }
}

<?php

namespace App\Models;

use App\Traits\BelongsToHospital;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    use BelongsToHospital;
    public function patient()
    {
        // This allows us to call $appointment->patient->name
        return $this->belongsTo(User::class, 'patient_id');
    }
}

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
}

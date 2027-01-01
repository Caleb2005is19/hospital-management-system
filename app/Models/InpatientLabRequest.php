<?php

namespace App\Models;

use App\Traits\BelongsToHospital;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InpatientLabRequest extends Model
{
    use HasFactory, BelongsToHospital;

    protected $fillable = [
        'hospital_id',
        'admission_id',
        'lab_order_id',
        'ordered_by',
        'test_name',
        'priority',
        'status',
        'clinical_notes',
        'results',
        'ordered_at',
        'completed_at',
    ];

    protected $casts = [
        'ordered_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function orderedBy()
    {
        return $this->belongsTo(User::class, 'ordered_by');
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function labOrder()
    {
        return $this->belongsTo(LabOrder::class, 'lab_order_id');
    }
}

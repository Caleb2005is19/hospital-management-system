<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InpatientLabRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'admission_id',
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
}

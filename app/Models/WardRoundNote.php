<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WardRoundNote extends Model
{
    use HasFactory;

    protected $fillable = [
        'admission_id',
        'clinician_id',
        'subjective',
        'objective',
        'assessment',
        'plan',
        'rounded_at',
    ];

    protected $casts = [
        'rounded_at' => 'datetime',
    ];

    public function clinician()
    {
        return $this->belongsTo(User::class, 'clinician_id');
    }
}

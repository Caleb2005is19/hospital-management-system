<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BedCleaningLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'bed_id',
        'housekeeper_id',
        'started_at',
        'completed_at',
        'status',
        'remarks',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function bed()
    {
        return $this->belongsTo(Bed::class);
    }

    public function housekeeper()
    {
        return $this->belongsTo(User::class, 'housekeeper_id');
    }
}

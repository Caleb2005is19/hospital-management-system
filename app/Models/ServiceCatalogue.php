<?php

namespace App\Models;

use App\Traits\BelongsToHospital;
use Illuminate\Database\Eloquent\Model;

class ServiceCatalogue extends Model
{
    use BelongsToHospital;

    protected $fillable = [
        'hospital_id',
        'code',
        'name',
        'category',
        'department',
        'unit_price',
        'cost_price',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}

<?php

namespace App\Models;

use App\Traits\BelongsToHospital;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
    use HasFactory, BelongsToHospital;

    protected $fillable = [
        'hospital_id',
        'item_name',
        'category',
        'dosage_form',
        'stock_quantity',
        'unit_price',
    ];

    public function logs()
    {
        return $this->hasMany(InventoryLog::class, 'inventory_id')->latest();
    }
}


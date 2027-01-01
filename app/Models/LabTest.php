<?php

namespace App\Models;

use App\Traits\BelongsToHospital;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabTest extends Model
{
    use BelongsToHospital;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_panel' => 'boolean',
            'panel_items' => 'array',
            'is_active' => 'boolean',
            'turnaround_minutes' => 'integer',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(LabOrder::class, 'lab_test_id');
    }

    public function serviceCatalogue(): BelongsTo
    {
        return $this->belongsTo(ServiceCatalogue::class, 'service_catalogue_id');
    }
}

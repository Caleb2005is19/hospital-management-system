<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hospital extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'slug',
        'facility_type',
        'suite_id',
        'email',
        'phone',
        'address',
        'billing_policy',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function suite(): BelongsTo
    {
        return $this->belongsTo(Suite::class);
    }

    public function moduleOverrides(): HasMany
    {
        return $this->hasMany(HospitalModuleOverride::class);
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class)->withoutGlobalScope('hospital');
    }

    public function encounters(): HasMany
    {
        return $this->hasMany(Encounter::class)->withoutGlobalScope('hospital');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function defaultId(): ?int
    {
        try {
            $id = static::where('code', 'LIFE-HQ')->value('id');
            if ($id) {
                return (int) $id;
            }

            if (static::count() === 1) {
                return (int) static::value('id');
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }
}

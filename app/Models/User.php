<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'room',
        'department',
        'address',
        'hospital_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function hospital()
    {
        return $this->belongsTo(Hospital::class);
    }

    public function bed()
    {
        return $this->hasOne(Bed::class, 'patient_id');
    }

    public function deactivatedBy()
    {
        return $this->belongsTo(self::class, 'deactivated_by');
    }

    public function role(): string
    {
        return $this->usertype ?: 'patient';
    }

    public function roleLabel(): string
    {
        return match ($this->role()) {
            'system_admin' => 'System Administrator',
            'hospital_manager' => 'Hospital Manager',
            'admin' => 'Hospital Admin',
            'doctor' => 'Clinician / Doctor',
            'nurse' => 'Nurse',
            'lab_manager' => 'Laboratory Manager',
            'lab_tech' => 'Laboratory Tech',
            'pharmacist' => 'Pharmacist',
            'radiologist' => 'Radiologist',
            'ward_manager' => 'Ward Manager',
            'receptionist' => 'Receptionist',
            'cashier' => 'Cashier / Billing',
            'patient' => 'Patient',
            default => ucfirst(str_replace('_', ' ', $this->role())),
        };
    }

    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role(), $roles, true);
    }

    public function isSystemAdmin(): bool
    {
        return $this->role() === 'system_admin';
    }

    public function isHospitalManager(): bool
    {
        return in_array($this->role(), ['hospital_manager', 'admin'], true);
    }

    public function isAdmin(): bool
    {
        return $this->isHospitalManager();
    }

    public function isLabManager(): bool
    {
        return in_array($this->role(), ['lab_manager', 'hospital_manager', 'admin'], true);
    }

    public function isWardManager(): bool
    {
        return in_array($this->role(), ['ward_manager', 'hospital_manager', 'admin'], true);
    }

    public function hasModule(string $moduleKey): bool
    {
        return app(\App\Services\ModuleEntitlementService::class)->userCanAccessModule($this, $moduleKey);
    }

    public function isActive(): bool
    {
        return $this->is_active !== false;
    }
}

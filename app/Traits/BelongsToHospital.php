<?php

namespace App\Traits;

use App\Models\Hospital;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToHospital
{
    public static function bootBelongsToHospital(): void
    {
        static::addGlobalScope('hospital', function (Builder $builder) {
            if (TenantContext::isBypassed()) {
                return;
            }

            if (TenantContext::shouldFailClosed()) {
                $builder->whereRaw('1 = 0');

                return;
            }

            if (TenantContext::hasHospital()) {
                $builder->where(
                    $builder->getModel()->getTable() . '.hospital_id',
                    TenantContext::id()
                );

                return;
            }

            // Fallback when an authenticated user exists without middleware (e.g., direct calls in tests).
            if (Auth::check()) {
                $user = Auth::user();
                if ($user->isSystemAdmin()) {
                    return;
                }
                if ($user->hospital_id) {
                    $builder->where(
                        $builder->getModel()->getTable() . '.hospital_id',
                        (int) $user->hospital_id
                    );

                    return;
                }
                $builder->whereRaw('1 = 0');
            }
        });

        static::creating(function ($model) {
            if (! empty($model->hospital_id)) {
                return;
            }

            if (TenantContext::hasHospital()) {
                $model->hospital_id = TenantContext::id();

                return;
            }

            if (Auth::check() && Auth::user()->hospital_id) {
                $model->hospital_id = (int) Auth::user()->hospital_id;

                return;
            }

            // Safe fallback for CLI/seeders/legacy unit tests when exactly one default hospital exists.
            $defaultId = Hospital::defaultId();
            if ($defaultId) {
                $model->hospital_id = $defaultId;
            }
        });
    }

    public function hospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class);
    }

    public function scopeWithoutHospitalScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope('hospital');
    }
}

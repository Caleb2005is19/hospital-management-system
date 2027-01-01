<?php

namespace App\Models;

use App\Traits\BelongsToHospital;
use Illuminate\Database\Eloquent\Model;

class AdminAuditLog extends Model
{
    use BelongsToHospital;

    public $timestamps = false;

    protected $fillable = [
        'hospital_id',
        'user_id',
        'action',
        'severity',
        'target_type',
        'target_id',
        'target_label',
        'summary',
        'meta',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function record(
        string $action,
        string $summary,
        string $severity = 'info',
        ?string $targetType = null,
        ?int $targetId = null,
        ?string $targetLabel = null,
        array $meta = [],
        ?int $hospitalId = null
    ): self {
        $request = request();
        $resolvedHospitalId = $hospitalId ?? auth()->user()?->hospital_id;

        return self::create([
            'hospital_id' => $resolvedHospitalId,
            'user_id' => auth()->id(),
            'action' => $action,
            'severity' => $severity,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'target_label' => $targetLabel,
            'summary' => $summary,
            'meta' => empty($meta) ? null : $meta,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 500) : null,
            'created_at' => now(),
        ]);
    }
}

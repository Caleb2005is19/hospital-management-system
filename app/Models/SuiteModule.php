<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuiteModule extends Model
{
    protected $fillable = [
        'suite_id',
        'module_key',
    ];

    public function suite(): BelongsTo
    {
        return $this->belongsTo(Suite::class);
    }
}

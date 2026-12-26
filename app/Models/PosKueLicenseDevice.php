<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PosKueLicenseDevice extends Model
{
    protected $fillable = [
        'license_id',
        'device_uuid',
        'device_token_hash',
        'device_name',
        'platform',
        'app_version',
        'status',
        'activated_at',
        'last_validated_at',
        'offline_valid_until',
    ];

    protected function casts(): array
    {
        return [
            'activated_at' => 'datetime',
            'last_validated_at' => 'datetime',
            'offline_valid_until' => 'datetime',
        ];
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(
            PosKueLicenseEvent::class,
            'device_id'
        );
    }
}

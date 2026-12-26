<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosKueLicenseEvent extends Model
{
    protected $fillable = [
        'license_id',
        'device_id',
        'event',
        'description',
        'ip_address',
    ];

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(
            PosKueLicenseDevice::class,
            'device_id'
        );
    }
}

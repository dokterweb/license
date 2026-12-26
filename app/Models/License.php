<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class License extends Model
{
    protected $fillable = [
        'product_id',
        'license_hash',
        'license_key_encrypted',
        'buyer_name',
        'buyer_email',
        'status',
        'activated_at',
        'expires_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'activated_at' => 'datetime',
            'expires_at' => 'datetime',
            'license_key_encrypted' => 'encrypted',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function activation(): HasOne
    {
        return $this->hasOne(LicenseActivation::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(LicenseLog::class);
    }


    public function posKueDevices(): HasMany
    {
        return $this->hasMany(PosKueLicenseDevice::class);
    }

    public function posKueEvents(): HasMany
    {
        return $this->hasMany(PosKueLicenseEvent::class);
    }

}

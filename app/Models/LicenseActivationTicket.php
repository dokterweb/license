<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LicenseActivationTicket extends Model
{
    protected $fillable = [
        'license_activation_id',
        'token_hash',
        'expires_at',
        'consumed_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function activation(): BelongsTo
    {
        return $this->belongsTo(
            LicenseActivation::class,
            'license_activation_id'
        );
    }

    public function isUsable(): bool
    {
        return !$this->consumed_at
            && !$this->revoked_at
            && $this->expires_at->isFuture();
    }
}

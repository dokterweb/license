<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LicenseActivation extends Model
{
    protected $fillable = [
        'license_id',
        'google_sub',
        'google_email',
        'spreadsheet_id',
        'activated_at',
        'last_seen_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'activated_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }
    
    public function tickets(): HasMany
    {
        return $this->hasMany(
            LicenseActivationTicket::class
        );
    }
}
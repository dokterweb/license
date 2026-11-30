<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LicenseLog extends Model
{
    protected $fillable = [
        'license_id',
        'event',
        'google_email',
        'description',
        'ip_address',
    ];

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }
}
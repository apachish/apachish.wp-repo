<?php

namespace Apachish\WpRepo\Models;

use Apachish\WpRepo\Models\Concerns\BelongsToProject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A record of a token you've issued, kept for your own bookkeeping (renewals, support
 * lookups). The plugin verifies tokens offline using only the product's public key, so
 * this table is never consulted at runtime — deleting or editing a row here does not
 * revoke the token already handed to the customer.
 */
class WpIssuedLicense extends Model
{
    use BelongsToProject;

    protected $table = 'wp_issued_licenses';

    protected $guarded = [];

    protected $casts = [
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            $model->uuid ??= (string) Str::uuid();
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(WpLicenseProduct::class, 'wp_license_product_id');
    }

    public function isLifetime(): bool
    {
        return $this->expires_at === null;
    }
}

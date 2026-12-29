<?php

namespace Apachish\WpRepo\Models;

use Apachish\WpRepo\Models\Concerns\BelongsToProject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * One signing keypair per sold product. The public key is safe to read (it ships inside
 * the plugin you sell); the private key is encrypted at rest and must never be exposed
 * via the panel, an API response, or logs.
 */
class WpLicenseProduct extends Model
{
    use BelongsToProject;

    protected $table = 'wp_license_products';

    protected $guarded = [];

    protected $hidden = ['private_key'];

    protected $casts = ['private_key' => 'encrypted'];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            $model->uuid ??= (string) Str::uuid();
        });
    }

    public function issuedLicenses(): HasMany
    {
        return $this->hasMany(WpIssuedLicense::class);
    }
}

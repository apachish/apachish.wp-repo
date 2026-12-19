<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One signing keypair per sold product (e.g. "wc-bulk-product-editor-pro").
        // The private key is encrypted at rest (Laravel's `encrypted` cast, keyed off APP_KEY)
        // and never leaves this server. The public key ships inside the product's own code.
        Schema::create('wp_license_products', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->unsignedBigInteger('project_id')->nullable()->index();
            $t->string('slug')->index(); // e.g. "wc-bulk-product-editor-pro" — free-form, your own naming
            $t->string('name')->nullable();
            $t->string('public_key'); // base64, safe to expose — ships inside the sold plugin
            $t->text('private_key');  // encrypted cast — NEVER expose, never ships anywhere
            $t->timestamps();

            $t->unique(['project_id', 'slug']);
        });

        // Record of every license token you've issued, for your own bookkeeping (renewals,
        // support lookups, "which domains did this customer activate"). This table is NOT
        // consulted by the plugin at runtime — the plugin verifies the token offline using
        // only the public key, so editing/deleting rows here does not revoke anything already
        // issued. `revoked_at` is informational unless you later add an online revocation check.
        Schema::create('wp_issued_licenses', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->unsignedBigInteger('project_id')->nullable()->index();
            $t->foreignId('wp_license_product_id')->constrained('wp_license_products')->cascadeOnDelete();
            $t->string('domain')->index();
            $t->string('customer_name')->nullable();
            $t->string('customer_email')->nullable();
            $t->text('token'); // the full issued string, so you can resend it without re-signing
            $t->timestamp('expires_at')->nullable(); // null = lifetime
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wp_issued_licenses');
        Schema::dropIfExists('wp_license_products');
    }
};

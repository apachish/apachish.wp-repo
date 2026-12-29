<?php

namespace Apachish\WpRepo\Http\Controllers;

use Apachish\WpRepo\Models\WpLicenseProduct;
use Apachish\WpRepo\Support\LicenseSigner;
use Illuminate\Http\Request;

/**
 * Internal, server-to-server endpoint: your OWN WooCommerce shop calls this (e.g. right
 * after an order is completed) to issue a license automatically — no human needs to run
 * an Artisan command or click through the panel for every sale.
 *
 * Auth is a single shared secret (X-License-Api-Token), the same pattern already used
 * for POST /sites/register (`wp-repo.registration_token`). This is NOT meant to be called
 * by customer sites or exposed publicly — only your shop server should hold this token.
 */
class LicenseIssueApiController
{
    public function issue(Request $request)
    {
        $this->authenticate($request);

        $data = $request->validate([
            'slug' => ['required', 'string', 'max:100'],
            'domain' => ['required', 'regex:/^(?=.{4,253}$)([a-z0-9\p{L}]([a-z0-9\p{L}-]{0,61}[a-z0-9\p{L}])?\.)+[a-z\p{L}]{2,}$/iu'],
            'days' => ['nullable', 'integer', 'min:0'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            // Optional idempotency key (e.g. "order-123-item-5"): if a license was already
            // issued for this exact key, the same record is returned instead of a new one.
            'idempotency_key' => ['nullable', 'string', 'max:191'],
        ]);

        $product = WpLicenseProduct::withoutGlobalScopes()->where('slug', $data['slug'])->first();
        abort_unless($product, 404, 'unknown product slug');

        if (!empty($data['idempotency_key'])) {
            $existing = $product->issuedLicenses()
                ->withoutGlobalScopes()
                ->where('idempotency_key', $data['idempotency_key'])
                ->first();

            if ($existing) {
                return response()->json([
                    'token' => $existing->token,
                    'domain' => $existing->domain,
                    'expires_at' => $existing->expires_at?->toIso8601String(),
                    'reused' => true,
                ]);
            }
        }

        $result = LicenseSigner::issue(
            privateKeyB64: $product->private_key,
            domain: $data['domain'],
            customer: $data['customer_name'] ?? null,
            days: (int) ($data['days'] ?? 0),
        );

        $license = $product->issuedLicenses()->create([
            'domain' => $result['domain'],
            'customer_name' => $data['customer_name'] ?? null,
            'customer_email' => $data['customer_email'] ?? null,
            'token' => $result['token'],
            'expires_at' => $result['exp'] > 0 ? now()->setTimestamp($result['exp']) : null,
            'idempotency_key' => $data['idempotency_key'] ?? null,
        ]);

        return response()->json([
            'token' => $license->token,
            'domain' => $license->domain,
            'expires_at' => $license->expires_at?->toIso8601String(),
            'reused' => false,
        ], 201);
    }

    /** Lets the shop plugin populate a dropdown of valid product slugs without hardcoding them. */
    public function products(Request $request)
    {
        $this->authenticate($request);

        return response()->json(
            WpLicenseProduct::withoutGlobalScopes()->orderBy('name')->get(['slug', 'name'])
        );
    }

    private function authenticate(Request $request): void
    {
        $token = config('wp-repo.license_api_token');
        abort_unless($token, 404);
        abort_unless(hash_equals($token, (string) $request->header('X-License-Api-Token')), 403);
    }
}

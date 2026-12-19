<?php

namespace Apachish\WpRepo\Support;

/**
 * Core Ed25519 signing logic shared by the license console commands (and, later, any
 * Livewire panel). Token format and verification rules are intentionally identical to
 * the offline checker shipped inside the sold plugins (see each product's
 * includes/class-license-guard.php), so a token produced here is understood as-is by
 * the plugin with no translation step.
 *
 * Token shape: base64url(json payload) . '.' . base64url(signature)
 * Payload: {"domain": "...", "customer": "...", "exp": 0|timestamp, "lic": "..."}
 */
class LicenseSigner
{
    public static function generateKeypair(): array
    {
        $keypair = sodium_crypto_sign_keypair();

        return [
            'public_key' => base64_encode(sodium_crypto_sign_publickey($keypair)),
            'private_key' => base64_encode(sodium_crypto_sign_secretkey($keypair)),
        ];
    }

    /**
     * @param string $privateKeyB64 base64-encoded raw secret key (as stored, decrypted)
     * @param int $days 0 = lifetime, otherwise days from now
     */
    public static function issue(
        string $privateKeyB64,
        string $domain,
        ?string $customer = null,
        int $days = 0
    ): array {
        if ($days < 0) {
            throw new \InvalidArgumentException('days must be 0 (lifetime) or a positive number');
        }

        $domain = self::normalizeDomain($domain);
        $exp = $days > 0 ? now()->addDays($days)->timestamp : 0;

        $payload = [
            'domain' => $domain,
            'customer' => $customer ?? '',
            'exp' => $exp,
            'lic' => bin2hex(random_bytes(8)),
        ];

        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $secretKey = base64_decode($privateKeyB64, true);

        if ($secretKey === false || strlen($secretKey) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            throw new \RuntimeException('Invalid private key.');
        }

        $signature = sodium_crypto_sign_detached($json, $secretKey);

        $token = self::b64url($json).'.'.self::b64url($signature);

        return [
            'token' => $token,
            'domain' => $domain,
            'exp' => $exp,
            'lic' => $payload['lic'],
        ];
    }

    /** Same normalization the plugin-side checker applies before comparing domains. */
    public static function normalizeDomain(string $domain): string
    {
        $domain = strtolower(trim($domain));
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = preg_replace('#^www\.#', '', $domain);

        return rtrim($domain, '/');
    }

    private static function b64url(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }
}

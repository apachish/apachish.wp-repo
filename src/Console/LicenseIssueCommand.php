<?php

namespace Apachish\WpRepo\Console;

use Apachish\WpRepo\Models\WpLicenseProduct;
use Apachish\WpRepo\Support\LicenseSigner;
use Illuminate\Console\Command;

class LicenseIssueCommand extends Command
{
    protected $signature = 'wp-repo:license-issue
        {slug : Product identifier, as used with wp-repo:license-keypair}
        {domain : The site this license is locked to, e.g. customer-site.com}
        {--customer= : Customer name, for your own records}
        {--email= : Customer email, for your own records}
        {--days=0 : Validity in days from today; 0 = lifetime}';

    protected $description = 'Issue a signed, domain-locked license token for a product (one per sale)';

    public function handle(): int
    {
        $slug = (string) $this->argument('slug');
        $days = (int) $this->option('days');

        if ($days < 0) {
            $this->error('--days must be 0 (lifetime) or a positive number.');

            return self::FAILURE;
        }

        $product = WpLicenseProduct::where('slug', $slug)->first();

        if (! $product) {
            $this->error("No keypair found for \"{$slug}\". Run wp-repo:license-keypair {$slug} first.");

            return self::FAILURE;
        }

        $result = LicenseSigner::issue(
            privateKeyB64: $product->private_key,
            domain: (string) $this->argument('domain'),
            customer: $this->option('customer'),
            days: $days,
        );

        $product->issuedLicenses()->create([
            'domain' => $result['domain'],
            'customer_name' => $this->option('customer'),
            'customer_email' => $this->option('email'),
            'token' => $result['token'],
            'expires_at' => $result['exp'] > 0 ? now()->setTimestamp($result['exp']) : null,
        ]);

        $this->info("License issued for {$result['domain']} ({$slug}).");
        $this->line('Expires: '.($result['exp'] > 0 ? date('Y-m-d', $result['exp']) : 'never (lifetime)'));
        $this->newLine();
        $this->line('License key — give this to the customer:');
        $this->newLine();
        $this->line($result['token']);

        return self::SUCCESS;
    }
}

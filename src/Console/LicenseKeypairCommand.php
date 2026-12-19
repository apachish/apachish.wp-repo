<?php

namespace Apachish\WpRepo\Console;

use Apachish\WpRepo\Models\WpLicenseProduct;
use Apachish\WpRepo\Support\LicenseSigner;
use Illuminate\Console\Command;

class LicenseKeypairCommand extends Command
{
    protected $signature = 'wp-repo:license-keypair
        {slug : Your own identifier for the product, e.g. wc-bulk-product-editor-pro}
        {--name= : Optional display name}
        {--force : Replace an existing keypair for this slug (invalidates every license already issued for it)}';

    protected $description = 'Generate a signing keypair for a sold product (run once per product)';

    public function handle(): int
    {
        $slug = (string) $this->argument('slug');

        $existing = WpLicenseProduct::where('slug', $slug)->first();

        if ($existing && ! $this->option('force')) {
            $this->error("A keypair already exists for \"{$slug}\".");
            $this->line('Its public key: '.$existing->public_key);
            $this->newLine();
            $this->warn('Re-run with --force only if you understand this makes every license');
            $this->warn('already issued for this product invalid (the plugin will stop recognising');
            $this->warn('the old public key once you update it in the shipped code).');

            return self::FAILURE;
        }

        $pair = LicenseSigner::generateKeypair();

        $product = $existing ?? new WpLicenseProduct(['slug' => $slug]);
        $product->name = $this->option('name') ?: $product->name ?: $slug;
        $product->public_key = $pair['public_key'];
        $product->private_key = $pair['private_key'];
        $product->save();

        $this->info("Keypair ready for \"{$slug}\".");
        $this->newLine();
        $this->line('Paste this into the plugin\'s class-license-guard.php, as PUBLIC_KEY_B64:');
        $this->newLine();
        $this->line($pair['public_key']);
        $this->newLine();
        $this->warn('The private key is stored encrypted in this database and never shown again.');
        $this->warn('Issue licenses with: php artisan wp-repo:license-issue '.$slug.' <domain>');

        return self::SUCCESS;
    }
}

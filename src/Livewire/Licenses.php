<?php

namespace Apachish\WpRepo\Livewire;

use Apachish\WpRepo\Models\WpLicenseProduct;
use Apachish\WpRepo\Support\LicenseSigner;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Licenses extends Component
{
    public bool $showProductForm = false;

    public string $product_slug = '';

    public string $product_name = '';

    /** Just-generated public key, shown prominently once so it's easy to copy into the plugin. */
    public ?string $newPublicKey = null;

    /** Which product's "issue a license" form is currently open. */
    public ?int $issueProductId = null;

    public string $issue_domain = '';

    public string $issue_customer = '';

    public string $issue_email = '';

    public int $issue_days = 365;

    /** Just-issued token, shown prominently once so it's easy to copy/send to the customer. */
    public ?string $newToken = null;

    public ?string $message = null;

    public $project;

    public function mount(): void
    {
        Gate::authorize('manage-wp-repo');
        $this->project = current_project();
    }

    public function createProduct(): void
    {
        Gate::authorize('manage-wp-repo');

        $this->product_slug = strtolower(trim($this->product_slug));

        $this->validate([
            'product_slug' => ['required', 'regex:/^[a-z0-9][a-z0-9-]{1,98}[a-z0-9]$/', Rule::unique('wp_license_products', 'slug')],
            'product_name' => ['nullable', 'string', 'max:255'],
        ]);

        $pair = LicenseSigner::generateKeypair();

        WpLicenseProduct::create([
            'slug' => $this->product_slug,
            'name' => $this->product_name ?: $this->product_slug,
            'public_key' => $pair['public_key'],
            'private_key' => $pair['private_key'],
        ]);

        $this->newPublicKey = $pair['public_key'];
        $this->reset(['product_slug', 'product_name', 'showProductForm']);
    }

    /** Replaces a product's keypair. Every license issued with the OLD key stops validating
     *  once you update PUBLIC_KEY_B64 in the plugin — this is destructive, confirmed in the UI. */
    public function regenerateKeypair(int $id): void
    {
        Gate::authorize('manage-wp-repo');

        $product = $this->ownedProduct($id);
        $pair = LicenseSigner::generateKeypair();
        $product->update(['public_key' => $pair['public_key'], 'private_key' => $pair['private_key']]);

        $this->newPublicKey = $pair['public_key'];
    }

    public function deleteProduct(int $id): void
    {
        Gate::authorize('manage-wp-repo');
        $this->ownedProduct($id)->delete();
        $this->message = __('wp-repo::messages.deleted');
    }

    public function openIssueForm(int $productId): void
    {
        $this->ownedProduct($productId); // tenant check
        $this->issueProductId = $productId;
        $this->reset(['issue_domain', 'issue_customer', 'issue_email', 'newToken']);
        $this->issue_days = 365;
    }

    public function closeIssueForm(): void
    {
        $this->reset(['issueProductId', 'issue_domain', 'issue_customer', 'issue_email', 'newToken']);
    }

    public function issueLicense(): void
    {
        Gate::authorize('manage-wp-repo');

        $product = $this->ownedProduct((int) $this->issueProductId);

        $this->validate([
            'issue_domain' => ['required', 'regex:/^(?=.{4,253}$)([a-z0-9\p{L}]([a-z0-9\p{L}-]{0,61}[a-z0-9\p{L}])?\.)+[a-z\p{L}]{2,}$/iu'],
            'issue_customer' => ['nullable', 'string', 'max:255'],
            'issue_email' => ['nullable', 'email', 'max:255'],
            'issue_days' => ['required', 'integer', 'min:0'],
        ]);

        $result = LicenseSigner::issue(
            privateKeyB64: $product->private_key,
            domain: $this->issue_domain,
            customer: $this->issue_customer ?: null,
            days: $this->issue_days,
        );

        $product->issuedLicenses()->create([
            'domain' => $result['domain'],
            'customer_name' => $this->issue_customer ?: null,
            'customer_email' => $this->issue_email ?: null,
            'token' => $result['token'],
            'expires_at' => $result['exp'] > 0 ? now()->setTimestamp($result['exp']) : null,
        ]);

        $this->newToken = $result['token'];
        $this->reset(['issue_domain', 'issue_customer', 'issue_email']);
        $this->issue_days = 365;
    }

    /** Informational only — the plugin checks tokens offline and never sees this flag. */
    public function toggleRevoked(int $licenseId): void
    {
        Gate::authorize('manage-wp-repo');
        $license = \Apachish\WpRepo\Models\WpIssuedLicense::findOrFail($licenseId);
        $this->ownedProduct($license->wp_license_product_id);
        $license->update(['revoked_at' => $license->revoked_at ? null : now()]);
    }

    protected function ownedProduct(int $id): WpLicenseProduct
    {
        return WpLicenseProduct::findOrFail($id); // tenant scope applied by BelongsToProject
    }

    public function render()
    {
        return view('wp-repo::livewire.licenses', [
            'products' => WpLicenseProduct::withCount('issuedLicenses')
                ->with(['issuedLicenses' => fn ($q) => $q->latest()->limit(20)])
                ->orderBy('name')
                ->get(),
        ])->layout(config('wp-repo.panel.layout'));
    }
}

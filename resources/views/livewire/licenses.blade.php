<div dir="{{ in_array(app()->getLocale(), ['fa', 'ar', 'he']) ? 'rtl' : 'ltr' }}"
     class="mx-auto max-w-6xl space-y-5 p-6 text-slate-800 dark:text-slate-100">
    @include('wp-repo::partials.nav', ['active' => 'licenses'])

    @if ($message)
        <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm text-emerald-800 dark:border-emerald-700 dark:bg-emerald-950 dark:text-emerald-200">{{ $message }}</div>
    @endif

    @if ($newPublicKey)
        <div class="space-y-2 rounded-xl border border-indigo-300 bg-indigo-50 p-4 text-sm dark:border-indigo-700 dark:bg-indigo-950">
            <p class="font-medium">{{ __('wp-repo::messages.public_key') }} — {{ __('wp-repo::messages.public_key_notice') }}</p>
            <code class="block break-all rounded bg-white px-3 py-2 font-mono text-xs dark:bg-slate-900" dir="ltr">{{ $newPublicKey }}</code>
            <button wire:click="$set('newPublicKey', null)" class="text-xs underline">{{ __('wp-repo::messages.cancel') }}</button>
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold">{{ __('wp-repo::messages.license_products') }}</h2>
        <button type="button" wire:click="$toggle('showProductForm')" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">
            {{ __('wp-repo::messages.add_license_product') }}
        </button>
    </div>

    @if ($showProductForm)
        <form wire:submit="createProduct" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 sm:grid-cols-2 dark:border-slate-700 dark:bg-slate-900">
            <label class="space-y-1 text-sm">
                <span>{{ __('wp-repo::messages.slug') }}</span>
                <input wire:model="product_slug" type="text" dir="ltr" placeholder="wc-bulk-product-editor-pro"
                       class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 dark:border-slate-600 dark:bg-slate-950 text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-400/20">
                @error('product_slug') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </label>
            <label class="space-y-1 text-sm">
                <span>{{ __('wp-repo::messages.name') }}</span>
                <input wire:model="product_name" type="text" placeholder="WC Bulk Product Editor Pro"
                       class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 dark:border-slate-600 dark:bg-slate-950 text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-400/20">
            </label>
            <div class="sm:col-span-2">
                <button class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">{{ __('wp-repo::messages.save') }}</button>
            </div>
        </form>
    @endif

    @forelse ($products as $product)
        <section wire:key="product-{{ $product->id }}" class="rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3 dark:border-slate-700">
                <div>
                    <h3 class="font-semibold">{{ $product->name }}</h3>
                    <p class="text-xs text-slate-500" dir="ltr">{{ $product->slug }} · {{ $product->issued_licenses_count }} {{ __('wp-repo::messages.issued') }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-sm">
                    <button wire:click="openIssueForm({{ $product->id }})" class="text-indigo-600 hover:underline dark:text-indigo-400">
                        {{ __('wp-repo::messages.issue_license') }}
                    </button>
                    <button wire:click="regenerateKeypair({{ $product->id }})" wire:confirm="{{ __('wp-repo::messages.regenerate_keypair_confirm') }}" class="hover:underline">
                        {{ __('wp-repo::messages.regenerate') }}
                    </button>
                    <button wire:click="deleteProduct({{ $product->id }})" wire:confirm="{{ __('wp-repo::messages.confirm') }}" class="text-red-600 dark:text-red-400 hover:underline">
                        {{ __('wp-repo::messages.delete') }}
                    </button>
                </div>
            </header>

            <div class="space-y-2 border-b border-slate-100 px-4 py-3 text-xs dark:border-slate-800">
                <span class="text-slate-500">{{ __('wp-repo::messages.public_key') }}:</span>
                <code class="block break-all rounded bg-slate-50 px-2 py-1 font-mono dark:bg-slate-950" dir="ltr">{{ $product->public_key }}</code>
            </div>

            @if ($issueProductId === $product->id)
                <div class="border-b border-slate-100 px-4 py-4 dark:border-slate-800">
                    @if ($newToken)
                        <div class="mb-3 space-y-2 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm dark:border-amber-700 dark:bg-amber-950">
                            <p class="font-medium">{{ __('wp-repo::messages.license_key_once') }}</p>
                            <code class="block break-all rounded bg-white px-3 py-2 font-mono text-xs dark:bg-slate-900" dir="ltr">{{ $newToken }}</code>
                        </div>
                    @endif
                    <form wire:submit="issueLicense" class="grid gap-3 sm:grid-cols-2">
                        <label class="space-y-1 text-sm">
                            <span>{{ __('wp-repo::messages.domain') }}</span>
                            <input wire:model="issue_domain" type="text" dir="ltr" placeholder="customer-site.com"
                                   class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 dark:border-slate-600 dark:bg-slate-950 text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-400/20">
                            @error('issue_domain') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        </label>
                        <label class="space-y-1 text-sm">
                            <span>{{ __('wp-repo::messages.days') }}</span>
                            <input wire:model="issue_days" type="number" min="0" dir="ltr" placeholder="365"
                                   class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 dark:border-slate-600 dark:bg-slate-950 text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-400/20">
                            <span class="text-xs text-slate-500">{{ __('wp-repo::messages.days_hint') }}</span>
                        </label>
                        <label class="space-y-1 text-sm">
                            <span>{{ __('wp-repo::messages.customer_name') }}</span>
                            <input wire:model="issue_customer" type="text"
                                   class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 dark:border-slate-600 dark:bg-slate-950 text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-400/20">
                        </label>
                        <label class="space-y-1 text-sm">
                            <span>{{ __('wp-repo::messages.customer_email') }}</span>
                            <input wire:model="issue_email" type="email" dir="ltr"
                                   class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 dark:border-slate-600 dark:bg-slate-950 text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-400/20">
                            @error('issue_email') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        </label>
                        <div class="flex items-center gap-3 sm:col-span-2">
                            <button class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">{{ __('wp-repo::messages.issue_license') }}</button>
                            <button type="button" wire:click="closeIssueForm" class="text-sm hover:underline">{{ __('wp-repo::messages.cancel') }}</button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-2 text-start">{{ __('wp-repo::messages.domain') }}</th>
                            <th class="px-4 py-2 text-start">{{ __('wp-repo::messages.customer_name') }}</th>
                            <th class="px-4 py-2 text-start">{{ __('wp-repo::messages.expires') }}</th>
                            <th class="px-4 py-2 text-start">{{ __('wp-repo::messages.status') }}</th>
                            <th class="px-4 py-2 text-start">{{ __('wp-repo::messages.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($product->issuedLicenses as $lic)
                            <tr wire:key="lic-{{ $lic->id }}">
                                <td class="px-4 py-2" dir="ltr">{{ $lic->domain }}</td>
                                <td class="px-4 py-2">{{ $lic->customer_name ?? '—' }}</td>
                                <td class="px-4 py-2" dir="ltr">{{ $lic->expires_at?->format('Y-m-d') ?? __('wp-repo::messages.never_expires') }}</td>
                                <td class="px-4 py-2">
                                    <span class="rounded-full px-2 py-0.5 text-xs {{ $lic->revoked_at ? 'bg-red-100 text-red-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $lic->revoked_at ? __('wp-repo::messages.revoked') : __('wp-repo::messages.active') }}
                                    </span>
                                </td>
                                <td class="px-4 py-2 text-xs">
                                    <button wire:click="toggleRevoked({{ $lic->id }})" class="hover:underline" title="{{ __('wp-repo::messages.revoke_note') }}">
                                        {{ $lic->revoked_at ? __('wp-repo::messages.unmark_revoked') : __('wp-repo::messages.mark_revoked') }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-3 text-xs text-slate-500">{{ __('wp-repo::messages.none') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @empty
        <p class="text-sm text-slate-500">{{ __('wp-repo::messages.none') }}</p>
    @endforelse
</div>

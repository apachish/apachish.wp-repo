<?php

use Apachish\WpRepo\Http\Controllers\DownloadController;
use Apachish\WpRepo\Http\Controllers\LicenseIssueApiController;
use Apachish\WpRepo\Http\Controllers\SiteRegisterController;
use Apachish\WpRepo\Http\Controllers\UpdateController;
use Apachish\WpRepo\Http\Controllers\WebhookController;
use Apachish\WpRepo\Http\Middleware\AuthenticateWpSite;
use Illuminate\Support\Facades\Route;

Route::post('webhook/c/{uuid}', WebhookController::class)->name('wp-repo.webhook');

Route::get('check', [UpdateController::class, 'check'])
    ->middleware(AuthenticateWpSite::class)
    ->name('wp-repo.check');

Route::get('download/{version}', DownloadController::class)
    ->middleware('signed')
    ->name('wp-repo.download');

Route::post('sites/register', SiteRegisterController::class)->name('wp-repo.sites.register');

// Internal: called by your own WooCommerce shop after a sale, not by customer sites.
Route::post('license/issue', [LicenseIssueApiController::class, 'issue'])->name('wp-repo.license.issue');
Route::get('license/products', [LicenseIssueApiController::class, 'products'])->name('wp-repo.license.products');

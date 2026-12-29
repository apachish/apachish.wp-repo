<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wp_issued_licenses', function (Blueprint $t) {
            // Lets the issue API be called twice for the same sale (e.g. a retried webhook)
            // without creating a duplicate license record.
            $t->string('idempotency_key')->nullable()->index()->after('token');
        });
    }

    public function down(): void
    {
        Schema::table('wp_issued_licenses', function (Blueprint $t) {
            $t->dropColumn('idempotency_key');
        });
    }
};

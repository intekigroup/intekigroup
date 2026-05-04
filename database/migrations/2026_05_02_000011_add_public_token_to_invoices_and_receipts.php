<?php

use App\Models\Invoice;
use App\Models\Receipt;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $t) {
            $t->char('public_token', 26)->nullable()->unique()->after('number');
        });
        Schema::table('receipts', function (Blueprint $t) {
            $t->char('public_token', 26)->nullable()->unique()->after('number');
        });

        // Bypass global scopes (SoftDeletes, BrandScope) so this works on a fresh
        // DB where receipts has no deleted_at column yet.
        Invoice::query()->withoutGlobalScopes()->whereNull('public_token')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $r) {
                $r->forceFill(['public_token' => (string) Str::ulid()])->saveQuietly();
            }
        });
        Receipt::query()->withoutGlobalScopes()->whereNull('public_token')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $r) {
                $r->forceFill(['public_token' => (string) Str::ulid()])->saveQuietly();
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $t) {
            $t->dropUnique(['public_token']);
            $t->dropColumn('public_token');
        });
        Schema::table('receipts', function (Blueprint $t) {
            $t->dropUnique(['public_token']);
            $t->dropColumn('public_token');
        });
    }
};

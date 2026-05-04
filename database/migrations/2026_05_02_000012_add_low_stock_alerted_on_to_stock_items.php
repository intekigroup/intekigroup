<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('stock_items', function (Blueprint $t) {
            $t->date('low_stock_alerted_on')->nullable()->after('reorder_threshold');
        });
    }

    public function down(): void
    {
        Schema::table('stock_items', function (Blueprint $t) {
            $t->dropColumn('low_stock_alerted_on');
        });
    }
};

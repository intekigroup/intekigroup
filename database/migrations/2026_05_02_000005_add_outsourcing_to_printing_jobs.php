<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('printing_jobs', function (Blueprint $table) {
            $table->string('fulfillment', 16)->default('in_house')->after('priority'); // in_house | outsourced
            $table->foreignId('outsourced_supplier_id')->nullable()->after('fulfillment')
                  ->constrained('suppliers')->nullOnDelete();
            $table->decimal('outsourced_cost', 14, 2)->default(0)->after('outsourced_supplier_id');
            $table->string('outsourced_invoice_ref')->nullable()->after('outsourced_cost');
            $table->foreignId('outsourced_expense_id')->nullable()->after('outsourced_invoice_ref')
                  ->constrained('expenses')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('printing_jobs', function (Blueprint $table) {
            $table->dropForeign(['outsourced_supplier_id']);
            $table->dropForeign(['outsourced_expense_id']);
            $table->dropColumn(['fulfillment','outsourced_supplier_id','outsourced_cost','outsourced_invoice_ref','outsourced_expense_id']);
        });
    }
};

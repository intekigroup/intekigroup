<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('stock_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('sku')->nullable();
            $table->string('name');
            $table->string('category', 64)->nullable(); // paper, vinyl, ink, board, fabric, hardware, other
            $table->string('unit', 16)->default('pcs'); // pcs, m, sqm, kg, ream, roll, litre
            $table->decimal('cost_price',         14, 2)->default(0);
            $table->decimal('on_hand',            14, 3)->default(0);
            $table->decimal('reorder_threshold',  14, 3)->default(0);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['brand_id', 'sku']);
            $table->index(['brand_id', 'category']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_item_id')->constrained('stock_items')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('related');
            $table->string('type', 16); // receipt, issue, adjustment, consumption
            $table->decimal('quantity',      14, 3); // positive for receipt; negative for issue/consumption
            $table->decimal('balance_after', 14, 3);
            $table->decimal('unit_cost',     14, 2)->default(0);
            $table->string('reference')->nullable();
            $table->text('note')->nullable();
            $table->dateTime('occurred_at');
            $table->timestamps();
            $table->index(['stock_item_id', 'occurred_at']);
        });

        Schema::create('printing_job_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('printing_job_id')->constrained('printing_jobs')->cascadeOnDelete();
            $table->foreignId('stock_item_id')->constrained('stock_items')->cascadeOnDelete();
            $table->decimal('quantity_planned',  14, 3)->default(0);
            $table->decimal('quantity_consumed', 14, 3)->default(0);
            $table->dateTime('consumed_at')->nullable();
            $table->foreignId('consumed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['printing_job_id', 'stock_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('printing_job_materials');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_items');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->string('invoice_type', 16)->default('invoice'); // proforma, invoice, tax_invoice
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quotation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('prepared_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by_id')->nullable()->constrained('users')->nullOnDelete();

            // optional polymorphic allocation: project, printing_job, invitepro_event, subscription, video_project
            $table->string('allocation_type', 32)->default('general');
            $table->nullableMorphs('allocatable');

            $table->date('invoice_date');
            $table->date('due_date');
            $table->string('currency', 8)->default('TZS');
            $table->decimal('subtotal',         14, 2)->default(0);
            $table->decimal('discount_total',   14, 2)->default(0);
            $table->decimal('tax_total',        14, 2)->default(0);
            $table->decimal('grand_total',      14, 2)->default(0);
            $table->decimal('paid_total',       14, 2)->default(0);
            $table->decimal('balance',          14, 2)->default(0);
            $table->decimal('required_advance', 14, 2)->default(0);

            $table->text('terms')->nullable();
            $table->text('notes')->nullable();
            $table->text('payment_instructions')->nullable();
            $table->text('cancel_reason')->nullable();

            $table->string('status', 24)->default('draft'); // draft, pending_approval, approved, sent, viewed, partial, paid, overdue, cancelled, refunded, written_off
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['brand_id', 'status']);
            $table->index('due_date');
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('unit', 24)->default('pcs');
            $table->decimal('quantity',   14, 2)->default(1);
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->decimal('discount',   14, 2)->default(0);
            $table->decimal('tax_rate',    5, 2)->default(0);
            $table->decimal('line_total', 14, 2)->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('received_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('payment_date');
            $table->string('method', 24);  // cash, nmb, crdb, nbc, mpesa, airtel, halopesa, yas, selcom, transfer, cheque
            $table->string('reference')->nullable();
            $table->decimal('amount', 14, 2);
            $table->string('proof_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->date('receipt_date');
            $table->decimal('amount', 14, 2);
            $table->string('status', 16)->default('issued'); // draft, issued, cancelled, reversed
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipts');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};

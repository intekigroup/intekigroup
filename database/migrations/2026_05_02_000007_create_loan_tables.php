<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lender_supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('lender_name');                   // free-text fallback (banks rarely in suppliers)
            $table->string('purpose')->nullable();
            $table->decimal('principal',          14, 2);
            $table->string('currency', 8)->default('TZS');
            $table->decimal('interest_rate',      8, 4)->default(0);    // annual % (e.g. 18.00)
            $table->string('interest_method', 16)->default('reducing'); // flat | reducing | none
            $table->unsignedSmallInteger('tenor_months');               // total instalments
            $table->date('start_date');
            $table->date('first_repayment_date');
            $table->decimal('total_interest',     14, 2)->default(0);
            $table->decimal('total_repayable',    14, 2)->default(0);
            $table->decimal('paid_total',         14, 2)->default(0);
            $table->decimal('balance',            14, 2)->default(0);
            $table->string('status', 16)->default('active'); // active | settled | written_off | restructured
            $table->string('agreement_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['brand_id', 'status']);
        });

        Schema::create('loan_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('installment_no');
            $table->date('due_date');
            $table->decimal('principal_due',  14, 2);
            $table->decimal('interest_due',   14, 2);
            $table->decimal('total_due',      14, 2);
            $table->decimal('principal_paid', 14, 2)->default(0);
            $table->decimal('interest_paid',  14, 2)->default(0);
            $table->decimal('paid_amount',    14, 2)->default(0);
            $table->date('paid_at')->nullable();
            $table->string('status', 16)->default('pending'); // pending | partial | paid | overdue
            $table->timestamps();

            $table->unique(['loan_id', 'installment_no']);
            $table->index(['status', 'due_date']);
        });

        Schema::create('loan_repayments', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('loan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('expense_id')->nullable()->constrained('expenses')->nullOnDelete();
            $table->date('payment_date');
            $table->decimal('amount',          14, 2);
            $table->decimal('principal_paid',  14, 2)->default(0);
            $table->decimal('interest_paid',   14, 2)->default(0);
            $table->string('method', 24)->default('transfer');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['loan_id', 'payment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_repayments');
        Schema::dropIfExists('loan_schedules');
        Schema::dropIfExists('loans');
    }
};

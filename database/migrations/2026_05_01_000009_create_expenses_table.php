<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('expense_categories')->nullOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('group', 24)->default('general'); // general, printing, software, invitepro, subscription, video, hrm
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique('slug');
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('expense_categories')->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('requested_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('paid_by_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('expense_type', 24)->default('general');
            // general, project, printing_job, invitepro_event, subscription, video_project, staff, supplier_bill, recurring
            $table->string('allocation_type', 24)->default('general');
            $table->nullableMorphs('allocatable');

            $table->date('expense_date');
            $table->string('description');
            $table->decimal('amount',     14, 2);
            $table->decimal('paid_amount',14, 2)->default(0);
            $table->decimal('balance',    14, 2)->default(0);
            $table->boolean('tax_included')->default(false);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->string('currency', 8)->default('TZS');

            $table->string('payment_method', 24)->nullable();
            $table->string('payment_reference')->nullable();
            $table->string('paid_from_account')->nullable();
            $table->string('receipt_number')->nullable();
            $table->string('receipt_path')->nullable();
            $table->date('payment_date')->nullable();

            $table->text('rejection_reason')->nullable();
            $table->text('notes')->nullable();

            $table->string('status', 24)->default('draft');
            // draft, pending_approval, approved, partial, paid, rejected, cancelled, reversed
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['brand_id', 'status']);
            $table->index('expense_date');
        });

        Schema::create('expense_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_id')->constrained()->cascadeOnDelete();
            $table->string('allocatable_type');
            $table->unsignedBigInteger('allocatable_id');
            $table->decimal('amount', 14, 2);
            $table->decimal('percentage', 6, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['allocatable_type', 'allocatable_id']);
        });

        Schema::create('recurring_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('expense_categories')->nullOnDelete();
            $table->string('name');
            $table->decimal('amount', 14, 2);
            $table->string('frequency', 16)->default('monthly'); // weekly, monthly, quarterly, yearly
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->date('next_run_at')->nullable();
            $table->boolean('auto_create')->default(true);
            $table->boolean('auto_mark_paid')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('reminder_days_before')->default(3);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_expenses');
        Schema::dropIfExists('expense_allocations');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('expense_categories');
    }
};

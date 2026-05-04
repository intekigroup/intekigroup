<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->string('staff_code')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->string('full_name');
            $table->string('gender', 16)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('phone');
            $table->string('whatsapp')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('region')->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone')->nullable();
            $table->string('position');
            $table->string('employment_type', 24)->default('full_time'); // full_time, part_time, contract, freelancer, intern
            $table->string('work_mode', 16)->default('office');         // office, remote, hybrid, field
            $table->date('joining_date');
            $table->date('contract_start')->nullable();
            $table->date('contract_end')->nullable();
            $table->string('salary_type', 16)->default('monthly');      // monthly, daily, hourly, commission, mixed
            $table->decimal('basic_salary', 14, 2)->default(0);
            $table->decimal('daily_rate', 14, 2)->default(0);
            $table->decimal('hourly_rate', 14, 2)->default(0);
            $table->boolean('commission_eligible')->default(false);
            $table->boolean('overtime_eligible')->default(false);
            $table->string('payment_method', 16)->default('bank');      // bank, cash, mobile_money
            $table->string('bank_name')->nullable();
            $table->string('bank_account')->nullable();
            $table->string('mobile_money_number')->nullable();
            $table->string('status', 16)->default('active');            // active, on_leave, suspended, resigned, terminated
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('brand_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->unique(['brand_id', 'staff_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_staff');
        Schema::dropIfExists('staff');
        Schema::dropIfExists('departments');
    }
};

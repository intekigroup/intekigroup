<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_to_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->nullableMorphs('related');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('priority', 12)->default('normal');
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();
            $table->string('status', 24)->default('todo'); // todo, in_progress, waiting_client, waiting_approval, completed, cancelled
            $table->json('checklist')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('staff_activities', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('staff_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->nullableMorphs('related');
            $table->date('activity_date');
            $table->string('activity_type', 32); // design, development, printing_production, installation, invitepro_op, subscription_support, video_production, finance, hr_admin, meeting, training, delivery, research, maintenance, other
            $table->string('work_location', 16)->default('office');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->decimal('hours_logged', 5, 2)->default(0);
            $table->text('summary');
            $table->text('output')->nullable();
            $table->text('challenges')->nullable();
            $table->text('next_action')->nullable();
            $table->boolean('support_needed')->default(false);
            $table->json('details')->nullable(); // dynamic per activity_type
            $table->string('status', 16)->default('draft'); // draft, submitted, reviewed, approved, returned, rejected, locked
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('review_comment')->nullable();
            $table->unsignedTinyInteger('performance_rating')->nullable();
            $table->timestamps();
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->morphs('attachable');
            $table->foreignId('uploaded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('disk')->default('public');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('purpose', 32)->nullable(); // receipt, design, before_photo, after_photo, proof, contract, etc.
            $table->timestamps();
        });

        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->morphs('approvable');
            $table->foreignId('requested_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason')->nullable();
            $table->text('comment')->nullable();
            $table->string('status', 16)->default('pending'); // pending, approved, rejected, changes_requested
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 64);
            $table->string('module', 64)->nullable();
            $table->nullableMorphs('subject');
            $table->json('changes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->string('status', 16)->default('present'); // present, absent, late, half_day, leave, remote
            $table->string('work_location', 16)->default('office');
            $table->text('notes')->nullable();
            $table->foreignId('approved_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['staff_id', 'date']);
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained()->cascadeOnDelete();
            $table->foreignId('approved_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('leave_type', 24); // annual, sick, emergency, maternity, unpaid, study, off
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('total_days');
            $table->text('reason');
            $table->string('attachment_path')->nullable();
            $table->foreignId('handover_staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->string('status', 16)->default('pending'); // pending, approved, rejected, cancelled
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('staff_advances', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('staff_id')->constrained()->cascadeOnDelete();
            $table->foreignId('approved_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->text('reason');
            $table->string('deduction_method', 16)->default('once'); // once, installments
            $table->date('deduction_month');
            $table->decimal('installment_amount', 14, 2)->default(0);
            $table->decimal('paid_amount',        14, 2)->default(0);
            $table->decimal('outstanding',        14, 2)->default(0);
            $table->string('status', 16)->default('pending'); // pending, approved, rejected, paid, settled
            $table->date('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->date('period_month');
            $table->date('payment_date')->nullable();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('prepared_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('gross_total', 14, 2)->default(0);
            $table->decimal('deduction_total', 14, 2)->default(0);
            $table->decimal('net_total', 14, 2)->default(0);
            $table->string('status', 16)->default('draft');
            // draft, pending_approval, approved, partial, paid, rejected, locked, cancelled
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
        });

        Schema::create('payroll_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained()->cascadeOnDelete();
            $table->decimal('basic_salary',       14, 2)->default(0);
            $table->decimal('allowances',         14, 2)->default(0);
            $table->decimal('overtime',           14, 2)->default(0);
            $table->decimal('commission',         14, 2)->default(0);
            $table->decimal('bonus',              14, 2)->default(0);
            $table->decimal('advance_deduction',  14, 2)->default(0);
            $table->decimal('absence_deduction',  14, 2)->default(0);
            $table->decimal('other_deduction',    14, 2)->default(0);
            $table->decimal('gross_pay',          14, 2)->default(0);
            $table->decimal('net_pay',            14, 2)->default(0);
            $table->string('payment_method', 16)->default('bank');
            $table->string('status', 16)->default('draft'); // draft, approved, paid
            $table->date('paid_at')->nullable();
            $table->json('breakdown')->nullable();
            $table->timestamps();
        });

        Schema::create('communication_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('related');
            $table->string('channel', 12); // whatsapp, sms, email, call, internal
            $table->string('direction', 8)->default('out'); // in, out
            $table->string('recipient')->nullable();
            $table->string('template')->nullable();
            $table->string('subject')->nullable();
            $table->text('body')->nullable();
            $table->string('message_type', 24)->default('operational'); // marketing, sales, operational, reminder, support, internal, announcement
            $table->string('status', 16)->default('queued'); // queued, sent, delivered, read, failed, replied
            $table->text('error_reason')->nullable();
            $table->decimal('cost', 10, 4)->default(0);
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();

            $table->index(['brand_id', 'channel', 'status']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 32);
            $table->string('key', 64);
            $table->json('value')->nullable();
            $table->timestamps();
            $table->unique(['group', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('communication_messages');
        Schema::dropIfExists('payroll_lines');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('staff_advances');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('approvals');
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('staff_activities');
        Schema::dropIfExists('tasks');
    }
};

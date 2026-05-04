<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NOTE: every Schema::create in this migration is guarded with hasTable()
 * because the same tables are also created by 2026_05_01_000008/000009/000010.
 * This file used to be a duplicate that broke fresh `migrate`. Guards make it
 * idempotent — it now only creates a table if a prior migration didn't.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('invitepro_packages')) {
            Schema::create('invitepro_packages', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->text('description')->nullable();
                $table->unsignedInteger('guest_limit')->default(0);
                $table->unsignedInteger('whatsapp_included')->default(0);
                $table->unsignedInteger('sms_included')->default(0);
                $table->boolean('card_design_included')->default(true);
                $table->boolean('qr_scanning')->default(false);
                $table->boolean('phone_followup')->default(false);
                $table->boolean('map_sharing')->default(true);
                $table->decimal('price', 14, 2)->default(0);
                $table->decimal('extra_guest_price', 14, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('invitepro_events')) {
            Schema::create('invitepro_events', function (Blueprint $table) {
                $table->id();
                $table->string('number')->unique();
                $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
                $table->foreignId('client_id')->constrained()->cascadeOnDelete();
                $table->foreignId('package_id')->nullable()->constrained('invitepro_packages')->nullOnDelete();
                $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('name');
                $table->string('event_type', 32);
                $table->dateTime('event_date');
                $table->string('venue_name');
                $table->string('region')->nullable();
                $table->text('venue_address')->nullable();
                $table->string('map_url')->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->unsignedInteger('estimated_guests')->default(0);
                $table->json('channels')->nullable();
                $table->string('status', 24)->default('draft');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('invitepro_guests')) {
            Schema::create('invitepro_guests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('event_id')->constrained('invitepro_events')->cascadeOnDelete();
                $table->string('card_number')->unique();
                $table->string('name');
                $table->string('phone');
                $table->string('whatsapp')->nullable();
                $table->string('card_type', 16)->default('single');
                $table->unsignedTinyInteger('allowed_guests')->default(1);
                $table->string('table_number')->nullable();
                $table->boolean('is_vip')->default(false);
                $table->string('side', 16)->nullable();
                $table->string('qr_token')->unique();
                $table->string('status', 24)->default('not_sent');
                $table->dateTime('scanned_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->string('number')->unique();
                $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
                $table->foreignId('client_id')->constrained()->cascadeOnDelete();
                $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
                $table->foreignId('received_by_id')->nullable()->constrained('users')->nullOnDelete();
                $table->date('payment_date');
                $table->string('method', 24);
                $table->string('reference')->nullable();
                $table->decimal('amount', 14, 2);
                $table->string('proof_path')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('receipts')) {
            Schema::create('receipts', function (Blueprint $table) {
                $table->id();
                $table->string('number')->unique();
                $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
                $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
                $table->foreignId('client_id')->constrained()->cascadeOnDelete();
                $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
                $table->date('receipt_date');
                $table->decimal('amount', 14, 2);
                $table->string('status', 16)->default('issued');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('printing_jobs')) {
            Schema::create('printing_jobs', function (Blueprint $table) {
                $table->id();
                $table->string('number')->unique();
                $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
                $table->foreignId('client_id')->constrained()->cascadeOnDelete();
                $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('designer_id')->nullable()->constrained('staff')->nullOnDelete();
                $table->foreignId('production_staff_id')->nullable()->constrained('staff')->nullOnDelete();
                $table->foreignId('installer_id')->nullable()->constrained('staff')->nullOnDelete();
                $table->string('title');
                $table->string('service_type');
                $table->decimal('quantity', 14, 2)->default(1);
                $table->string('size')->nullable();
                $table->string('material')->nullable();
                $table->dateTime('deadline')->nullable();
                $table->string('priority', 12)->default('normal');
                $table->boolean('design_required')->default(true);
                $table->boolean('installation_required')->default(false);
                $table->boolean('delivery_required')->default(false);
                $table->string('location')->nullable();
                $table->decimal('material_cost',     14, 2)->default(0);
                $table->decimal('labour_cost',       14, 2)->default(0);
                $table->decimal('transport_cost',    14, 2)->default(0);
                $table->decimal('design_cost',       14, 2)->default(0);
                $table->decimal('installation_cost', 14, 2)->default(0);
                $table->decimal('other_cost',        14, 2)->default(0);
                $table->decimal('total_cost',        14, 2)->default(0);
                $table->decimal('selling_price',     14, 2)->default(0);
                $table->decimal('expected_profit',   14, 2)->default(0);
                $table->text('notes')->nullable();
                $table->string('status', 32)->default('new_request');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('subscriptions')) {
            Schema::create('subscriptions', function (Blueprint $table) {
                $table->id();
                $table->string('number')->unique();
                $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
                $table->foreignId('client_id')->constrained()->cascadeOnDelete();
                $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
                $table->string('product', 24);
                $table->string('package');
                $table->string('billing_cycle', 16)->default('monthly');
                $table->date('start_date');
                $table->date('expiry_date');
                $table->decimal('setup_fee',        14, 2)->default(0);
                $table->decimal('subscription_fee', 14, 2);
                $table->unsignedInteger('users_allowed')->default(1);
                $table->unsignedInteger('branches_allowed')->default(1);
                $table->string('support_level', 16)->default('basic');
                $table->string('status', 16)->default('draft');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('video_projects')) {
            Schema::create('video_projects', function (Blueprint $table) {
                $table->id();
                $table->string('number')->unique();
                $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
                $table->foreignId('client_id')->constrained()->cascadeOnDelete();
                $table->string('title');
                $table->string('project_type', 24);
                $table->dateTime('shoot_date')->nullable();
                $table->string('location')->nullable();
                $table->string('package')->nullable();
                $table->date('editing_deadline')->nullable();
                $table->string('delivery_format')->nullable();
                $table->json('crew_assigned')->nullable();
                $table->json('equipment_needed')->nullable();
                $table->string('status', 24)->default('new_inquiry');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('suppliers')) {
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
        }

        if (! Schema::hasTable('recurring_expenses')) {
            Schema::create('recurring_expenses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
                $table->foreignId('category_id')->nullable()->constrained('expense_categories')->nullOnDelete();
                $table->string('name');
                $table->decimal('amount', 14, 2);
                $table->string('frequency', 16)->default('monthly');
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
    }

    public function down(): void
    {
        // Drop only the tables this migration uniquely owns. The other tables
        // (payments/receipts/printing_jobs/subscriptions/video_projects/suppliers/
        // recurring_expenses) are dropped by the canonical migrations
        // (000008/000009/000010) — dropping them here would race rollback ordering.
        Schema::dropIfExists('invitepro_guests');
        Schema::dropIfExists('invitepro_events');
        Schema::dropIfExists('invitepro_packages');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('project_type', 32);
            // software, website, mobile_app, branding, seo, social, ai_training, video, custom_design
            $table->date('start_date')->nullable();
            $table->date('deadline')->nullable();
            $table->decimal('budget', 14, 2)->default(0);
            $table->text('description')->nullable();
            $table->string('status', 32)->default('draft');
            // draft, requirements, proposal, approved, in_progress, client_review, revision, completed, delivered, closed, cancelled
            $table->unsignedTinyInteger('progress')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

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
            $table->string('priority', 12)->default('normal'); // normal, urgent, express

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
            // new_request, quotation_sent, awaiting_payment, design, awaiting_approval, approved, materials_reserved,
            // in_production, ready_delivery, installation_scheduled, installed, awaiting_final_payment, closed, cancelled
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('invitepro_events', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->nullable();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('name');
            $table->string('event_type', 32); // wedding, sendoff, kitchen_party, birthday, corporate, contribution
            $table->dateTime('event_date');
            $table->string('venue_name');
            $table->string('region')->nullable();
            $table->text('venue_address')->nullable();
            $table->string('map_url')->nullable();
            $table->decimal('latitude',  10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('estimated_guests')->default(0);
            $table->json('channels')->nullable(); // ['whatsapp','sms','email']

            $table->string('status', 24)->default('draft');
            // draft, package_selected, awaiting_payment, ready, sending, in_progress, completed, cancelled
            $table->timestamps();
            $table->softDeletes();
        });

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
            $table->decimal('price',           14, 2)->default(0);
            $table->decimal('extra_guest_price',14, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('invitepro_guests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('invitepro_events')->cascadeOnDelete();
            $table->string('card_number')->unique();
            $table->string('name');
            $table->string('phone');
            $table->string('whatsapp')->nullable();
            $table->string('card_type', 16)->default('single'); // single, double, family, custom
            $table->unsignedTinyInteger('allowed_guests')->default(1);
            $table->string('table_number')->nullable();
            $table->boolean('is_vip')->default(false);
            $table->string('side', 16)->nullable(); // groom, bride, both, general
            $table->string('qr_token')->unique();
            $table->string('status', 24)->default('not_sent');
            // not_sent, sent, delivered, failed, confirmed, declined, representative, scanned, duplicate_scan
            $table->dateTime('scanned_at')->nullable();
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product', 24); // softshop, microfin
            $table->string('package');
            $table->string('billing_cycle', 16)->default('monthly'); // monthly, quarterly, annual
            $table->date('start_date');
            $table->date('expiry_date');
            $table->decimal('setup_fee',         14, 2)->default(0);
            $table->decimal('subscription_fee',  14, 2);
            $table->unsignedInteger('users_allowed')->default(1);
            $table->unsignedInteger('branches_allowed')->default(1);
            $table->string('support_level', 16)->default('basic'); // basic, standard, premium
            $table->string('status', 16)->default('draft');
            // draft, trial, active, due_soon, overdue, suspended, cancelled, expired
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('video_projects', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('project_type', 24); // event, commercial, documentary, social_ad, product, corporate
            $table->dateTime('shoot_date')->nullable();
            $table->string('location')->nullable();
            $table->string('package')->nullable();
            $table->date('editing_deadline')->nullable();
            $table->string('delivery_format')->nullable(); // mp4, fhd, 4k, social_cuts
            $table->json('crew_assigned')->nullable();
            $table->json('equipment_needed')->nullable();
            $table->string('status', 24)->default('new_inquiry');
            // new_inquiry, quotation_sent, booked, pre_production, shooting_scheduled, shooting_completed,
            // editing, client_review, revision, delivered, closed, cancelled
            $table->timestamps();
            $table->softDeletes();
        });

        // back-fill the FK on invitepro_events.package_id now that the table exists
        Schema::table('invitepro_events', function (Blueprint $table) {
            $table->foreign('package_id')->references('id')->on('invitepro_packages')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invitepro_events', function (Blueprint $table) {
            $table->dropForeign(['package_id']);
        });
        Schema::dropIfExists('video_projects');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('invitepro_guests');
        Schema::dropIfExists('invitepro_packages');
        Schema::dropIfExists('invitepro_events');
        Schema::dropIfExists('printing_jobs');
        Schema::dropIfExists('projects');
    }
};

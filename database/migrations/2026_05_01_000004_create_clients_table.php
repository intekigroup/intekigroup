<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('client_code')->unique();
            $table->string('client_type', 24)->default('individual'); // individual, company, ngo, school, hospital, lodge, government, event
            $table->string('name');
            $table->string('company_name')->nullable();
            $table->string('phone');
            $table->string('whatsapp')->nullable();
            $table->string('email')->nullable();
            $table->string('tin')->nullable();
            $table->string('vrn')->nullable();
            $table->string('region')->nullable();
            $table->text('address')->nullable();
            $table->string('source', 32)->nullable(); // referral, instagram, whatsapp, website, walkin, call, facebook
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->boolean('allow_whatsapp_marketing')->default(true);
            $table->boolean('allow_sms_marketing')->default(true);
            $table->boolean('allow_email_marketing')->default(true);
            $table->boolean('do_not_contact')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('phone');
            $table->index('email');
        });

        Schema::create('brand_client', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['brand_id', 'client_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_client');
        Schema::dropIfExists('clients');
    }
};

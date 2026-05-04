<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();          // PRINT, INVITE, IDS, SOFT, MICRO, TIME
            $table->string('name');
            $table->string('legal_name')->nullable();
            $table->string('type')->default('main');        // main, printing, saas, event, media
            $table->string('color', 16)->default('#1a3fe6');
            $table->string('logo_path')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('tin')->nullable();
            $table->string('vrn')->nullable();
            $table->text('address')->nullable();
            $table->json('bank_accounts')->nullable();
            $table->json('mobile_money')->nullable();
            $table->string('whatsapp_sender')->nullable();
            $table->string('sms_sender')->nullable();
            $table->string('invoice_prefix')->nullable();
            $table->string('proforma_prefix')->nullable();
            $table->string('receipt_prefix')->nullable();
            $table->text('default_terms')->nullable();
            $table->text('payment_instructions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brands');
    }
};

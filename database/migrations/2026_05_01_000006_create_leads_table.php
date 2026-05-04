<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('lead_code')->unique();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('phone');
            $table->string('whatsapp')->nullable();
            $table->string('email')->nullable();
            $table->string('source', 32)->nullable();
            $table->decimal('estimated_budget', 14, 2)->default(0);
            $table->string('priority', 12)->default('normal'); // low, normal, high, urgent
            $table->string('status', 24)->default('new');     // new, contacted, requirements, quotation_needed, quotation_sent, negotiation, won, lost, dormant, converted
            $table->dateTime('next_followup_at')->nullable();
            $table->text('notes')->nullable();
            $table->text('lost_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('next_followup_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};

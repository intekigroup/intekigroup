<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bot_flows', function (Blueprint $t) {
            $t->id();
            $t->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 191);
            $t->json('trigger_keywords')->nullable();   // array<string>; first match wins
            $t->string('start_step_key', 64)->default('start');
            $t->boolean('is_default')->default(false);  // if no keyword matches, use the default flow
            $t->boolean('is_active')->default(true);
            $t->json('config')->nullable();             // office_hours, fallback messages, etc.
            $t->timestamps();
        });

        Schema::create('bot_steps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('flow_id')->constrained('bot_flows')->cascadeOnDelete();
            $t->string('key', 64);                      // 'start', 'menu', 'ask_invoice_no'…
            $t->string('type', 16);                     // text | buttons | list | action
            $t->text('prompt')->nullable();             // body text (text/buttons/list); null for action
            $t->json('options')->nullable();            // buttons:[{id,title}] | list:[{title,rows:[…]}]
            $t->json('next')->nullable();               // {default:'next_key', '<reply_id>':'<key>'}
            $t->string('action', 32)->nullable();       // lookup_invoice | lookup_job | create_lead | handoff | end
            $t->json('action_config')->nullable();      // per-action params
            $t->integer('position')->default(0);
            $t->timestamps();
            $t->unique(['flow_id', 'key']);
        });

        Schema::create('bot_sessions', function (Blueprint $t) {
            $t->id();
            $t->string('phone', 32);                    // E.164 digits, no +
            $t->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('flow_id')->nullable()->constrained('bot_flows')->nullOnDelete();
            $t->string('current_step_key', 64)->nullable();
            $t->json('context')->nullable();            // captured answers
            $t->boolean('handed_off')->default(false);  // bot paused, human is replying
            $t->timestamp('handoff_until')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
            $t->index(['phone', 'brand_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_sessions');
        Schema::dropIfExists('bot_steps');
        Schema::dropIfExists('bot_flows');
    }
};

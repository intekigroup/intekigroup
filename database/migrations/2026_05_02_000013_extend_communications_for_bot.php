<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('communication_messages', function (Blueprint $t) {
            $t->string('conversation_id', 32)->nullable()->after('related_id')->index();
            $t->string('in_reply_to_id', 191)->nullable()->after('provider_message_id');
            $t->json('json_payload')->nullable()->after('in_reply_to_id');
            $t->json('interactive')->nullable()->after('json_payload'); // outbound buttons / list payload
            $t->string('media_type', 32)->nullable()->after('interactive');
            $t->string('media_url', 1024)->nullable()->after('media_type');
        });
    }

    public function down(): void
    {
        Schema::table('communication_messages', function (Blueprint $t) {
            $t->dropColumn(['conversation_id', 'in_reply_to_id', 'json_payload', 'interactive', 'media_type', 'media_url']);
        });
    }
};

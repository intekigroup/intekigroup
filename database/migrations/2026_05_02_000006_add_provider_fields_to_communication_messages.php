<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('communication_messages', function (Blueprint $table) {
            $table->string('provider_message_id', 191)->nullable()->after('cost');
            $table->string('provider_status', 32)->nullable()->after('provider_message_id');
            $table->index(['provider_message_id']);
        });
    }

    public function down(): void
    {
        Schema::table('communication_messages', function (Blueprint $table) {
            $table->dropIndex(['provider_message_id']);
            $table->dropColumn(['provider_message_id','provider_status']);
        });
    }
};

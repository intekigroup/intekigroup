<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('communication_messages', function (Blueprint $t) {
            $t->timestamp('read_at')->nullable()->after('sent_at');
            $t->index(['conversation_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::table('communication_messages', function (Blueprint $t) {
            $t->dropIndex(['conversation_id', 'read_at']);
            $t->dropColumn('read_at');
        });
    }
};

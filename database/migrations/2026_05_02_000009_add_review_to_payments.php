<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('status', 16)->default('confirmed')->after('notes');
            $table->string('source', 16)->default('staff')->after('status'); // staff | portal
            $table->foreignId('reviewed_by_id')->nullable()->after('source')->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable()->after('reviewed_by_id');
            $table->text('rejection_reason')->nullable()->after('reviewed_at');
        });
        // Backfill: every existing payment is already counted into invoice totals -> 'confirmed'
        DB::table('payments')->update(['status' => 'confirmed', 'source' => 'staff']);
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by_id']);
            $table->dropColumn(['status', 'source', 'reviewed_by_id', 'reviewed_at', 'rejection_reason']);
        });
    }
};

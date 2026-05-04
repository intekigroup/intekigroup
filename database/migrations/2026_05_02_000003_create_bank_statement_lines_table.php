<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bank_statement_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('uploaded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('statement_date');
            $table->date('value_date')->nullable();
            $table->string('direction', 8)->default('in'); // in | out
            $table->decimal('amount', 14, 2);
            $table->decimal('balance', 14, 2)->nullable();
            $table->string('reference')->nullable();
            $table->string('counterparty')->nullable();
            $table->text('description')->nullable();
            $table->json('raw_row')->nullable();
            $table->string('row_hash', 64)->unique();   // dedupe key
            $table->string('status', 16)->default('unmatched'); // unmatched | matched | ignored
            $table->foreignId('matched_payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->dateTime('matched_at')->nullable();
            $table->foreignId('matched_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['brand_id', 'statement_date']);
            $table->index(['status', 'amount']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('bank_statement_line_id')->nullable()->after('proof_path')
                  ->constrained('bank_statement_lines')->nullOnDelete();
            $table->dateTime('reconciled_at')->nullable()->after('bank_statement_line_id');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['bank_statement_line_id']);
            $table->dropColumn(['bank_statement_line_id','reconciled_at']);
        });
        Schema::dropIfExists('bank_statement_lines');
    }
};

<?php

use App\Models\Client;
use App\Models\Lead;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $t) {
            $t->char('phone_normalized', 9)->nullable()->after('whatsapp')->index();
        });
        Schema::table('leads', function (Blueprint $t) {
            $t->char('phone_normalized', 9)->nullable()->after('whatsapp')->index();
        });

        // Backfill — strip non-digits, keep last 9.
        $normalize = function (?string $s): ?string {
            if (! $s) return null;
            $d = preg_replace('/\D+/', '', $s) ?? '';
            return strlen($d) >= 9 ? substr($d, -9) : null;
        };

        Client::withoutGlobalScopes()->orderBy('id')->chunkById(500, function ($rows) use ($normalize) {
            foreach ($rows as $c) {
                $tail = $normalize($c->phone) ?? $normalize($c->whatsapp);
                if ($tail) $c->forceFill(['phone_normalized' => $tail])->saveQuietly();
            }
        });
        Lead::withoutGlobalScopes()->orderBy('id')->chunkById(500, function ($rows) use ($normalize) {
            foreach ($rows as $l) {
                $tail = $normalize($l->phone) ?? $normalize($l->whatsapp);
                if ($tail) $l->forceFill(['phone_normalized' => $tail])->saveQuietly();
            }
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $t) {
            $t->dropIndex(['phone_normalized']);
            $t->dropColumn('phone_normalized');
        });
        Schema::table('leads', function (Blueprint $t) {
            $t->dropIndex(['phone_normalized']);
            $t->dropColumn('phone_normalized');
        });
    }
};

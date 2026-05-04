<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->string('avatar_path')->nullable()->after('phone');
            $table->foreignId('default_brand_id')->nullable()->constrained('brands')->nullOnDelete()->after('avatar_path');
            $table->string('status', 16)->default('active')->after('default_brand_id'); // active, suspended, disabled
            $table->boolean('can_login')->default(true)->after('status');
            $table->timestamp('last_login_at')->nullable()->after('can_login');
        });

        Schema::create('brand_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->unique(['brand_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_user');
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['default_brand_id']);
            $table->dropColumn(['phone', 'avatar_path', 'default_brand_id', 'status', 'can_login', 'last_login_at']);
        });
    }
};

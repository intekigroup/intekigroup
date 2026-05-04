<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['brand_id', 'slug']);
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('service_categories')->nullOnDelete();
            $table->string('code')->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('unit', 24)->default('pcs'); // pcs, month, year, package, project, sqm, meter
            $table->string('service_type', 24)->default('one_time'); // one_time, subscription, package, project, printing_job
            $table->decimal('default_price', 14, 2)->default(0);
            $table->decimal('cost_estimate', 14, 2)->default(0);
            $table->boolean('taxable')->default(false);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->boolean('requires_project')->default(false);
            $table->boolean('requires_job_workflow')->default(false);
            $table->boolean('requires_subscription')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
        Schema::dropIfExists('service_categories');
    }
};

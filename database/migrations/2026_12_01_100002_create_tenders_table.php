<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            // Assigned on publish (TEN-{year}-{id}). Drafts have none.
            $table->string('reference_number', 30)->nullable()->unique();
            $table->string('title', 100);
            $table->foreignId('category_id')->nullable()->constrained('tender_categories')->nullOnDelete();
            $table->foreignId('governorate_id')->nullable()->constrained('governorates')->nullOnDelete();
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('description', 500)->nullable();
            $table->text('scope_of_work')->nullable();
            $table->text('qualification_requirements')->nullable();
            $table->decimal('estimated_budget', 12, 2)->nullable();
            $table->unsignedInteger('execution_duration_days')->nullable();
            $table->date('expected_start_date')->nullable();
            $table->dateTime('offers_deadline')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('contact_title')->nullable();
            $table->string('contact_email')->nullable();
            $table->enum('status', ['draft', 'open', 'paused', 'awarded', 'completed', 'cancelled'])->default('draft');
            $table->string('cancellation_reason', 500)->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('saves_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['institution_id', 'status']);
            $table->index('offers_deadline');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenders');
    }
};

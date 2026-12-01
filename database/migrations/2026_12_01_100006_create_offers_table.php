<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            // OFF-{year}-{id}, assigned right after insert.
            $table->string('reference_number', 30)->nullable()->unique();
            $table->foreignId('tender_id')->constrained('tenders')->cascadeOnDelete();
            // A user whose role is contractor or craftsman.
            $table->foreignId('provider_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('total_price', 12, 2);
            $table->unsignedInteger('execution_duration_days');
            $table->unsignedInteger('validity_days');
            $table->unsignedInteger('warranty_months')->nullable();
            $table->unsignedInteger('team_size')->nullable();
            $table->unsignedInteger('start_within_days')->nullable();
            $table->text('cover_message')->nullable();
            $table->json('strengths')->nullable();
            $table->enum('status', ['new', 'reviewed', 'shortlisted', 'accepted', 'rejected', 'withdrawn'])->default('new');
            $table->string('rejection_reason', 500)->nullable();
            // Institution-only. Must never be exposed outside /api/institution/*.
            $table->text('internal_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['tender_id', 'provider_id']);
            $table->index(['tender_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offers');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Progress reports from the provider (S3-12). progress_percent here is the
 * provider's own estimate, for display only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('submitted_by')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('progress_percent')->nullable();
            $table->text('completed_work')->nullable();
            $table->text('pending_work')->nullable();
            $table->text('obstacles')->nullable();
            $table->enum('status', ['pending_review', 'reviewed'])->default('pending_review');
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_updates');
    }
};

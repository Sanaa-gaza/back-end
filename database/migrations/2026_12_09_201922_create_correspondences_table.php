<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Formal letters between an institution and a provider (Sprint 3 spec, S3-16).
 * Created now for "طلب توضيح" on an offer (S3-07); the inbox/sent/archive
 * endpoints come with S3-16 on top of this same table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('correspondences', function (Blueprint $table) {
            $table->id();
            // COR-{year}-{id}, assigned right after insert.
            $table->string('reference_number', 30)->nullable()->unique();
            $table->foreignId('project_id')->nullable()->constrained('projects')->cascadeOnDelete();
            $table->foreignId('offer_id')->nullable()->constrained('offers')->cascadeOnDelete();
            // Replies point at the letter they answer.
            $table->foreignId('parent_id')->nullable()->constrained('correspondences')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->enum('type', ['extension_request', 'payment_request', 'milestone_notice', 'clarification_request', 'reply', 'general']);
            $table->string('subject', 150);
            $table->text('body');
            $table->enum('status', ['new', 'under_review', 'replied', 'closed'])->default('new');
            $table->timestamp('read_at')->nullable();
            // Archiving is per side: one party archiving does not hide it from the other.
            $table->timestamp('sender_archived_at')->nullable();
            $table->timestamp('recipient_archived_at')->nullable();
            $table->timestamps();

            $table->index(['sender_id', 'created_at']);
            $table->index(['recipient_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('correspondences');
    }
};

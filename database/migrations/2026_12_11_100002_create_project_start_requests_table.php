<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "طلب بدء التنفيذ" (S3-11). Submitted by the provider (provider sprint;
 * seeded for now), approved or sent back by the institution.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_start_requests', function (Blueprint $table) {
            $table->id();
            // REQ-START-{year}-{id}, assigned right after insert.
            $table->string('reference_number', 30)->nullable()->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->text('message')->nullable();
            $table->date('proposed_start_date')->nullable();
            $table->enum('status', ['pending', 'approved', 'changes_requested'])->default('pending');
            $table->json('missing_items')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamp('response_due_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_start_requests');
    }
};

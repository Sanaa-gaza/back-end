<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Final handover (S3-13). Submitted by the provider (provider sprint; seeded
 * for now), which moves the project to "delivery".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_handovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->enum('status', ['pending', 'changes_requested', 'approved'])->default('pending');
            // Display only until payments are decided (§10 #3).
            $table->decimal('final_payment_amount', 12, 2)->nullable();
            $table->timestamp('inspection_at')->nullable();
            $table->text('inspection_notes')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_handovers');
    }
};

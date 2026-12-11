<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "طلب تحديث التنفيذ" (S3-12, 28.png): the institution asks for a report. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_update_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->json('items');
            $table->text('details')->nullable();
            $table->enum('priority', ['normal', 'urgent'])->default('normal');
            $table->timestamp('due_at')->nullable();
            $table->enum('status', ['open', 'fulfilled'])->default('open');
            $table->foreignId('fulfilled_by_update_id')->nullable()->constrained('project_updates')->nullOnDelete();
            $table->timestamps();

            $table->index(['project_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_update_requests');
    }
};

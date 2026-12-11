<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The five fixed handover documents (S3-13). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_handover_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('handover_id')->constrained('project_handovers')->cascadeOnDelete();
            $table->enum('type', [
                'site_handover_report',
                'as_built_drawings',
                'warranty_certificates',
                'operation_manuals',
                'final_clearance',
            ]);
            $table->enum('status', ['received', 'requested', 'missing'])->default('missing');
            $table->foreignId('attachment_id')->nullable()->constrained('attachments')->nullOnDelete();
            $table->timestamp('requested_at')->nullable();
            $table->timestamps();

            $table->unique(['handover_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_handover_documents');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Site photos (S3-12). Read-only for the institution this sprint. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('caption', 255)->nullable();
            $table->enum('phase', ['before', 'during', 'after']);
            $table->date('taken_on')->nullable();
            // Seeded for now; an approval endpoint comes later.
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'phase']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_photos');
    }
};

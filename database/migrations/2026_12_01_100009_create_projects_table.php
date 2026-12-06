<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Created automatically when an institution accepts an offer.
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            // PRJ-{year}-{id}, assigned right after insert.
            $table->string('reference_number', 30)->nullable()->unique();
            $table->foreignId('tender_id')->unique()->constrained('tenders')->cascadeOnDelete();
            $table->foreignId('offer_id')->unique()->constrained('offers')->cascadeOnDelete();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('provider_id')->constrained('users')->cascadeOnDelete();
            // Snapshots taken at award time.
            $table->string('title', 100);
            $table->decimal('contract_value', 12, 2);
            $table->unsignedInteger('duration_days');
            // Same names the frontend already uses.
            $table->enum('status', ['pending', 'executing', 'delivery', 'completed'])->default('pending');
            $table->timestamp('started_at')->nullable();
            $table->date('expected_end_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['institution_id', 'status']);
            $table->index(['provider_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attachments', function (Blueprint $table) {
            $table->string('original_name')->nullable()->after('file_type');
            $table->unsignedBigInteger('size_bytes')->nullable()->after('original_name');
            $table->foreignId('uploaded_by')->nullable()->after('size_bytes')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('attachments', function (Blueprint $table) {
            $table->dropForeign(['uploaded_by']);
            $table->dropColumn(['original_name', 'size_bytes', 'uploaded_by']);
        });
    }
};

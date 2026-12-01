<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Re-added for craftsmen (dropped in 2026_10_04_220149) because the craftsman
     * dashboard brings it back, and added for contractors since offers show it for both.
     */
    public function up(): void
    {
        Schema::table('craftsmen', function (Blueprint $table) {
            $table->unsignedTinyInteger('years_experience')->nullable()->after('bio');
        });

        Schema::table('contractors', function (Blueprint $table) {
            $table->unsignedTinyInteger('years_experience')->nullable()->after('workers_count');
        });
    }

    public function down(): void
    {
        Schema::table('craftsmen', function (Blueprint $table) {
            $table->dropColumn('years_experience');
        });

        Schema::table('contractors', function (Blueprint $table) {
            $table->dropColumn('years_experience');
        });
    }
};

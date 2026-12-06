<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fixed here on purpose: the backfill describes the rule as it was when this
     * migration ran, even if config('subscriptions.trial_days') changes later.
     */
    private const TRIAL_DAYS = 30;

    public function up(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            $table->timestamp('trial_ends_at')->nullable()->after('verified_by');
            $table->timestamp('subscription_ends_at')->nullable()->after('trial_ends_at');
        });

        // Existing institutions: the free month counts from their account creation date.
        DB::table('institutions')
            ->join('users', 'users.id', '=', 'institutions.user_id')
            ->select('institutions.id', 'users.created_at')
            ->orderBy('institutions.id')
            ->get()
            ->each(function ($row) {
                DB::table('institutions')->where('id', $row->id)->update([
                    'trial_ends_at' => Carbon::parse($row->created_at ?? now())->addDays(self::TRIAL_DAYS),
                ]);
            });
    }

    public function down(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            $table->dropColumn(['trial_ends_at', 'subscription_ends_at']);
        });
    }
};

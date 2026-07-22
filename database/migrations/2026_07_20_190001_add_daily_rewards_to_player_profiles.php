<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('player_profiles', function (Blueprint $table) {
            $table->date('daily_reward_last_claimed_date')->nullable()->after('onboarding_reward_granted');
            $table->unsignedTinyInteger('daily_reward_cycle_index')->default(1)->after('daily_reward_last_claimed_date');
            $table->unsignedSmallInteger('daily_reward_streak')->default(0)->after('daily_reward_cycle_index');
            $table->unsignedInteger('daily_reward_total_claims')->default(0)->after('daily_reward_streak');
        });
    }

    public function down(): void
    {
        Schema::table('player_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'daily_reward_last_claimed_date',
                'daily_reward_cycle_index',
                'daily_reward_streak',
                'daily_reward_total_claims',
            ]);
        });
    }
};

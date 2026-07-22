<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('player_profiles', function (Blueprint $table) {
            $table->unsignedTinyInteger('onboarding_step')->default(0)->after('combat_available_at');
            $table->timestamp('onboarding_completed_at')->nullable()->after('onboarding_step');
            $table->boolean('onboarding_reward_granted')->default(false)->after('onboarding_completed_at');
        });

        DB::table('player_profiles')->update([
            'onboarding_completed_at' => now(),
            'onboarding_step' => 255,
        ]);
    }

    public function down(): void
    {
        Schema::table('player_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'onboarding_step',
                'onboarding_completed_at',
                'onboarding_reward_granted',
            ]);
        });
    }
};

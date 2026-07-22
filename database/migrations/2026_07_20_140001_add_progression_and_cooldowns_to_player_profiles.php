<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('player_profiles', function (Blueprint $table) {
            $table->unsignedInteger('experience')->default(0)->after('current_day');
            $table->unsignedSmallInteger('successful_missions_since_day')->default(0)->after('experience');
            $table->timestamp('mining_available_at')->nullable()->after('successful_missions_since_day');
            $table->timestamp('mission_available_at')->nullable()->after('mining_available_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('player_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'experience',
                'successful_missions_since_day',
                'mining_available_at',
                'mission_available_at',
            ]);
        });
    }
};

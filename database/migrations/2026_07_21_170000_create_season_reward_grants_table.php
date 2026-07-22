<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_round_archives', function (Blueprint $table) {
            $table->timestamp('report_finalized_at')->nullable()->after('archived_at');
            $table->timestamp('rewards_assigned_at')->nullable()->after('report_finalized_at');
        });

        Schema::create('season_reward_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_round_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reward_key', 64);
            $table->string('reward_type', 32);
            $table->string('reward_label');
            $table->json('payload')->nullable();
            $table->foreignId('granted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('granted_at');
            $table->timestamps();

            $table->unique(['game_round_id', 'user_id', 'reward_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('season_reward_grants');
        Schema::table('game_round_archives', function (Blueprint $table) {
            $table->dropColumn(['report_finalized_at', 'rewards_assigned_at']);
        });
    }
};

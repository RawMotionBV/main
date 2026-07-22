<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('encounter_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('encounter_id')->constrained()->restrictOnDelete();
            $table->foreignId('sector_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 32);
            $table->string('outcome', 32);
            $table->unsignedInteger('player_power')->default(0);
            $table->unsignedInteger('enemy_power')->default(0);
            $table->unsignedInteger('reward_credits')->nullable();
            $table->unsignedInteger('reward_iron')->nullable();
            $table->unsignedInteger('reward_crystal')->nullable();
            $table->unsignedInteger('reward_gas')->nullable();
            $table->text('summary')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'resolved_at']);
        });

        Schema::table('player_profiles', function (Blueprint $table) {
            $table->timestamp('combat_available_at')->nullable()->after('diplomacy_available_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encounter_runs');

        Schema::table('player_profiles', function (Blueprint $table) {
            $table->dropColumn('combat_available_at');
        });
    }
};

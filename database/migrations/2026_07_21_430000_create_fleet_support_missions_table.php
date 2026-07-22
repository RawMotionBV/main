<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fleet_support_missions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_round_id')->constrained('game_rounds')->cascadeOnDelete();
            $table->string('mission_type', 32);
            $table->foreignId('fleet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('origin_planet_id')->constrained('planets')->cascadeOnDelete();
            $table->foreignId('beneficiary_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('target_planet_id')->constrained('planets')->cascadeOnDelete();
            $table->foreignId('fleet_strike_id')->nullable()->constrained('fleet_strikes')->nullOnDelete();
            $table->foreignId('timed_queue_item_id')->nullable()->constrained('timed_queue_items')->nullOnDelete();
            $table->foreignId('return_timed_queue_item_id')->nullable()->constrained('timed_queue_items')->nullOnDelete();
            $table->string('status', 32);
            $table->json('ship_ids');
            $table->unsignedInteger('ship_count')->default(0);
            $table->unsignedInteger('power_snapshot')->default(0);
            $table->unsignedInteger('travel_seconds')->default(0);
            $table->timestamp('departs_at')->nullable();
            $table->timestamp('arrives_at')->nullable();
            $table->timestamp('defense_deadline_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->json('result_payload')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['game_round_id', 'mission_type', 'status']);
            $table->index(['target_planet_id', 'status']);
            $table->index(['fleet_strike_id', 'status']);
            $table->index(['fleet_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fleet_support_missions');
    }
};

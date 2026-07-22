<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fleet_strikes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_round_id')->constrained('game_rounds')->cascadeOnDelete();
            $table->foreignId('fleet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('origin_planet_id')->constrained('planets')->cascadeOnDelete();
            $table->foreignId('target_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('target_planet_id')->constrained('planets')->cascadeOnDelete();
            $table->foreignId('timed_queue_item_id')->nullable()->constrained('timed_queue_items')->nullOnDelete();
            $table->foreignId('battle_id')->nullable()->constrained('battles')->nullOnDelete();
            $table->string('status', 32);
            $table->json('ship_ids');
            $table->unsignedInteger('ship_count')->default(0);
            $table->unsignedInteger('attack_power_snapshot')->default(0);
            $table->unsignedInteger('travel_seconds')->default(0);
            $table->timestamp('departs_at')->nullable();
            $table->timestamp('arrives_at')->nullable();
            $table->timestamp('returns_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['game_round_id', 'status']);
            $table->index(['fleet_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fleet_strikes');
    }
};

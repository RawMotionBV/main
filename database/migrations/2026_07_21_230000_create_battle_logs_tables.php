<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('battle_logs')) {
            Schema::create('battle_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('battle_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('game_round_id')->constrained()->cascadeOnDelete();
                $table->string('status', 32)->default('resolved');
                $table->string('winner_side', 32)->nullable();
                $table->unsignedInteger('attacker_power')->nullable();
                $table->unsignedInteger('defender_power')->nullable();
                $table->text('resolution_note')->nullable();
                $table->string('summary_key', 64)->nullable();
                $table->json('battle_snapshots')->nullable();
                $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['game_round_id', 'resolved_at']);
            });
        }

        if (! Schema::hasTable('battle_log_participants')) {
            Schema::create('battle_log_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('battle_log_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('side', 16)->nullable();
            $table->string('role', 32);
            $table->unsignedInteger('ships_committed')->default(0);
            $table->unsignedInteger('power_contribution')->default(0);
            $table->unsignedInteger('effective_power')->nullable();
            $table->integer('point_delta')->default(0);
            $table->timestamps();

            $table->unique(['battle_log_id', 'user_id']);
            $table->index(['user_id', 'battle_log_id']);
            });
        }

        if (! Schema::hasTable('battle_log_factors')) {
            Schema::create('battle_log_factors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('battle_log_id')->constrained()->cascadeOnDelete();
            $table->string('factor_key', 64);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['battle_log_id', 'factor_key']);
            });
        }

        if (! Schema::hasTable('battle_log_events')) {
            Schema::create('battle_log_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('battle_log_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence')->default(0);
            $table->string('event_type', 64);
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['battle_log_id', 'sequence']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('battle_log_events');
        Schema::dropIfExists('battle_log_factors');
        Schema::dropIfExists('battle_log_participants');
        Schema::dropIfExists('battle_logs');
    }
};

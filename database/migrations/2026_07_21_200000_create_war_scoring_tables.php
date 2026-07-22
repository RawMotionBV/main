<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('planets')) {
            Schema::create('planets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sector_id')->nullable()->constrained()->nullOnDelete();
                $table->string('name');
                $table->string('slug')->unique();
                $table->unsignedSmallInteger('max_players')->default(20);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['is_active', 'sort_order']);
            });
        }

        if (! Schema::hasTable('alliances')) {
            Schema::create('alliances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('game_round_id')->nullable()->constrained()->nullOnDelete();
                $table->string('name');
                $table->string('tag', 8)->nullable();
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index('game_round_id');
            });
        } elseif (! Schema::hasColumn('alliances', 'game_round_id')) {
            Schema::table('alliances', function (Blueprint $table) {
                $table->foreignId('game_round_id')->nullable()->after('id')->constrained()->nullOnDelete();
            });
        }

        if (! Schema::hasTable('alliance_members')) {
            Schema::create('alliance_members', function (Blueprint $table) {
                $table->id();
                $table->foreignId('alliance_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('role', 32)->default('member');
                $table->timestamp('joined_at')->useCurrent();
                $table->timestamps();

                $table->unique('user_id');
                $table->index('alliance_id');
            });
        }

        if (! Schema::hasTable('alliance_round_activations')) {
            Schema::create('alliance_round_activations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('alliance_id')->constrained()->cascadeOnDelete();
                $table->foreignId('game_round_id')->constrained()->cascadeOnDelete();
                $table->timestamp('activated_at')->nullable();
                $table->boolean('next_round_fee_waived')->default(false);
                $table->timestamps();

                $table->unique(['alliance_id', 'game_round_id']);
            });
        }

        if (! Schema::hasTable('alliance_round_rewards')) {
            Schema::create('alliance_round_rewards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('alliance_id')->constrained()->cascadeOnDelete();
                $table->foreignId('game_round_id')->constrained()->cascadeOnDelete();
                $table->string('reward_type', 64);
                $table->json('meta')->nullable();
                $table->timestamp('granted_at')->useCurrent();
                $table->timestamps();

                $table->index(['game_round_id', 'reward_type']);
            });
        }

        if (! Schema::hasTable('player_research')) {
            Schema::create('player_research', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('research_key', 64);
                $table->unsignedSmallInteger('level')->default(0);
                $table->timestamps();

                $table->unique(['user_id', 'research_key']);
            });
        }

        if (! Schema::hasTable('player_round_scores')) {
            Schema::create('player_round_scores', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('game_round_id')->constrained()->cascadeOnDelete();
                $table->integer('points')->default(0);
                $table->integer('base_points')->default(0);
                $table->timestamps();

                $table->unique(['user_id', 'game_round_id']);
                $table->index(['game_round_id', 'points']);
            });
        }

        if (! Schema::hasTable('player_round_score_events')) {
            Schema::create('player_round_score_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('player_round_score_id')->constrained()->cascadeOnDelete();
                $table->integer('delta');
                $table->string('reason', 128);
                $table->json('meta')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('round_planet_assignments')) {
            Schema::create('round_planet_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('game_round_id')->constrained()->cascadeOnDelete();
                $table->foreignId('planet_id')->constrained()->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['user_id', 'game_round_id']);
                $table->index(['game_round_id', 'planet_id']);
            });
        }

        if (! Schema::hasTable('battles')) {
            Schema::create('battles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('game_round_id')->constrained()->cascadeOnDelete();
                $table->foreignId('primary_defender_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('created_by_user_id')->constrained('users')->cascadeOnDelete();
                $table->string('status', 32)->default('pending');
                $table->string('winner_side', 32)->nullable();
                $table->unsignedInteger('attacker_power')->nullable();
                $table->unsignedInteger('defender_power')->nullable();
                $table->text('resolution_note')->nullable();
                $table->timestamp('launched_at')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->index(['game_round_id', 'status']);
            });
        }

        if (! Schema::hasTable('battle_participants')) {
            Schema::create('battle_participants', function (Blueprint $table) {
                $table->id();
                $table->foreignId('battle_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('role', 32);
                $table->unsignedInteger('effective_power')->nullable();
                $table->timestamp('joined_at')->useCurrent();
                $table->timestamps();

                $table->unique(['battle_id', 'user_id']);
                $table->index(['battle_id', 'role']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('battle_participants');
        Schema::dropIfExists('battles');
        Schema::dropIfExists('round_planet_assignments');
        Schema::dropIfExists('player_round_score_events');
        Schema::dropIfExists('player_round_scores');
        Schema::dropIfExists('player_research');
        Schema::dropIfExists('alliance_round_rewards');
        Schema::dropIfExists('alliance_round_activations');
        Schema::dropIfExists('alliance_members');
        Schema::dropIfExists('alliances');
        Schema::dropIfExists('planets');
    }
};

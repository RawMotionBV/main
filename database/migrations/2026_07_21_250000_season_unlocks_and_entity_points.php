<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('season_entity_point_values')) {
            Schema::create('season_entity_point_values', function (Blueprint $table) {
                $table->id();
                $table->string('entity_type', 64);
                $table->unsignedBigInteger('entity_id')->nullable();
                $table->string('entity_key', 128)->nullable();
                $table->integer('points')->default(0);
                $table->integer('points_per_level')->nullable();
                $table->string('label')->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['entity_type', 'entity_id', 'entity_key'], 'season_entity_points_unique');
                $table->index(['entity_type', 'is_active']);
            });
        }

        if (! Schema::hasTable('season_unlock_trees')) {
            Schema::create('season_unlock_trees', function (Blueprint $table) {
                $table->id();
                $table->string('slug')->unique();
                $table->string('name');
                $table->string('category', 32)->default('general');
                $table->text('description')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('season_unlock_nodes')) {
            Schema::create('season_unlock_nodes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('season_unlock_tree_id')->constrained()->cascadeOnDelete();
                $table->foreignId('parent_id')->nullable()->constrained('season_unlock_nodes')->nullOnDelete();
                $table->string('slug');
                $table->string('name');
                $table->text('description')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->string('linked_entity_type', 64)->nullable();
                $table->unsignedBigInteger('linked_entity_id')->nullable();
                $table->json('unlock_cost_json')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['season_unlock_tree_id', 'slug']);
            });
        }

        if (! Schema::hasTable('player_season_unlocks')) {
            Schema::create('player_season_unlocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('game_round_id')->constrained()->cascadeOnDelete();
                $table->foreignId('season_unlock_node_id')->constrained()->cascadeOnDelete();
                $table->timestamp('unlocked_at');
                $table->timestamps();

                $table->unique(['user_id', 'game_round_id', 'season_unlock_node_id'], 'player_season_unlock_unique');
                $table->index(['game_round_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('season_reset_audits')) {
            Schema::create('season_reset_audits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('game_round_id')->constrained()->cascadeOnDelete();
                $table->foreignId('triggered_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->json('counts')->nullable();
                $table->timestamp('executed_at');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('season_reset_audits');
        Schema::dropIfExists('player_season_unlocks');
        Schema::dropIfExists('season_unlock_nodes');
        Schema::dropIfExists('season_unlock_trees');
        Schema::dropIfExists('season_entity_point_values');
    }
};

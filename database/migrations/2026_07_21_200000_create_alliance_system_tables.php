<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_rounds', function (Blueprint $table) {
            if (! Schema::hasColumn('game_rounds', 'season_phase')) {
                $table->string('season_phase', 32)->default('pre_season')->after('status');
            }
            if (! Schema::hasColumn('game_rounds', 'active_season_start_at')) {
                $table->timestamp('active_season_start_at')->nullable()->after('start_at');
            }
            if (! Schema::hasColumn('game_rounds', 'membership_locked_at')) {
                $table->timestamp('membership_locked_at')->nullable()->after('active_season_start_at');
            }
        });

        if (Schema::hasTable('alliances')) {
            Schema::table('alliances', function (Blueprint $table) {
                if (! Schema::hasColumn('alliances', 'sector_id')) {
                    $table->foreignId('sector_id')->nullable()->constrained()->nullOnDelete();
                }
                if (! Schema::hasColumn('alliances', 'founder_user_id')) {
                    $table->foreignId('founder_user_id')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('alliances', 'motto')) {
                    $table->text('motto')->nullable();
                }
                if (! Schema::hasColumn('alliances', 'activation_fee_cents')) {
                    $table->unsignedInteger('activation_fee_cents')->default(999);
                }
                if (! Schema::hasColumn('alliances', 'activation_paid_at')) {
                    $table->timestamp('activation_paid_at')->nullable();
                }
                if (! Schema::hasColumn('alliances', 'activation_reference')) {
                    $table->string('activation_reference')->nullable();
                }
                if (! Schema::hasColumn('alliances', 'activation_paid_by_user_id')) {
                    $table->foreignId('activation_paid_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                }
            });
        } else {
            Schema::create('alliances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('game_round_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('sector_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('founder_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('name');
                $table->string('tag', 8)->nullable();
                $table->text('motto')->nullable();
                $table->unsignedInteger('activation_fee_cents')->default(999);
                $table->timestamp('activation_paid_at')->nullable();
                $table->string('activation_reference')->nullable();
                $table->foreignId('activation_paid_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index('game_round_id');
            });
        }

        if (Schema::hasTable('alliance_members')) {
            Schema::table('alliance_members', function (Blueprint $table) {
                if (! Schema::hasColumn('alliance_members', 'left_at')) {
                    $table->timestamp('left_at')->nullable();
                }
            });
        } else {
            Schema::create('alliance_members', function (Blueprint $table) {
                $table->id();
                $table->foreignId('alliance_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('role', 32);
                $table->timestamp('joined_at')->useCurrent();
                $table->timestamp('left_at')->nullable();
                $table->timestamps();

                $table->unique(['alliance_id', 'user_id']);
                $table->index(['user_id', 'left_at']);
            });
        }

        if (Schema::hasTable('player_round_scores')) {
            Schema::table('player_round_scores', function (Blueprint $table) {
                if (! Schema::hasColumn('player_round_scores', 'score')) {
                    $table->unsignedBigInteger('score')->default(0);
                }
                if (! Schema::hasColumn('player_round_scores', 'points')) {
                    $table->integer('points')->default(0);
                }
                if (! Schema::hasColumn('player_round_scores', 'base_points')) {
                    $table->integer('base_points')->default(0);
                }
            });
        } else {
            Schema::create('player_round_scores', function (Blueprint $table) {
                $table->id();
                $table->foreignId('game_round_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->unsignedBigInteger('score')->default(0);
                $table->integer('points')->default(0);
                $table->integer('base_points')->default(0);
                $table->timestamps();

                $table->unique(['game_round_id', 'user_id']);
                $table->index(['game_round_id', 'score']);
            });
        }

        if (! Schema::hasTable('alliance_support_troops')) {
            Schema::create('alliance_support_troops', function (Blueprint $table) {
                $table->id();
                $table->foreignId('alliance_id')->constrained()->cascadeOnDelete();
                $table->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('to_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedInteger('troop_count');
                $table->string('status', 32)->default('pledged');
                $table->text('note')->nullable();
                $table->timestamps();

                $table->index(['alliance_id', 'status']);
            });
        }

        if (! Schema::hasTable('alliance_audit_logs')) {
            Schema::create('alliance_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('alliance_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('game_round_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('action');
                $table->text('message');
                $table->json('meta')->nullable();
                $table->timestamps();

                $table->index(['game_round_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('alliance_audit_logs');
        Schema::dropIfExists('alliance_support_troops');
        Schema::dropIfExists('player_round_scores');
        Schema::dropIfExists('alliance_members');
        Schema::dropIfExists('alliances');
        Schema::table('game_rounds', function (Blueprint $table) {
            $table->dropColumn(['season_phase', 'active_season_start_at', 'membership_locked_at']);
        });
    }
};

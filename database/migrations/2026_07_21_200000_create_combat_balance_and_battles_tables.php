<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('game_balance_settings')) {
            Schema::create('game_balance_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->json('value');
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedInteger('version')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('battles')) {
            Schema::create('battles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('game_round_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('primary_defender_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('attacker_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('defender_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('sector_id')->nullable()->constrained('sectors')->nullOnDelete();
                $table->string('status', 32)->default('pending');
                $table->string('winner_side', 32)->nullable();
                $table->unsignedInteger('attacker_power')->nullable();
                $table->unsignedInteger('defender_power')->nullable();
                $table->text('resolution_note')->nullable();
                $table->timestamp('launched_at')->nullable();
                $table->timestamp('defense_deadline_at')->nullable();
                $table->timestamp('resolves_at')->nullable();
                $table->json('balance_snapshot')->nullable();
                $table->foreignId('winner_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('resolution_summary')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'resolves_at']);
            });
        } else {
            Schema::table('battles', function (Blueprint $table) {
                if (! Schema::hasColumn('battles', 'game_round_id')) {
                    $table->foreignId('game_round_id')->nullable()->constrained()->nullOnDelete();
                }
                if (! Schema::hasColumn('battles', 'primary_defender_user_id')) {
                    $table->foreignId('primary_defender_user_id')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('battles', 'created_by_user_id')) {
                    $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('battles', 'attacker_user_id')) {
                    $table->foreignId('attacker_user_id')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('battles', 'defender_user_id')) {
                    $table->foreignId('defender_user_id')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('battles', 'winner_side')) {
                    $table->string('winner_side', 32)->nullable();
                }
                if (! Schema::hasColumn('battles', 'attacker_power')) {
                    $table->unsignedInteger('attacker_power')->nullable();
                }
                if (! Schema::hasColumn('battles', 'defender_power')) {
                    $table->unsignedInteger('defender_power')->nullable();
                }
                if (! Schema::hasColumn('battles', 'resolution_note')) {
                    $table->text('resolution_note')->nullable();
                }
                if (! Schema::hasColumn('battles', 'balance_snapshot')) {
                    $table->json('balance_snapshot')->nullable();
                }
                if (! Schema::hasColumn('battles', 'winner_user_id')) {
                    $table->foreignId('winner_user_id')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('battles', 'resolution_summary')) {
                    $table->text('resolution_summary')->nullable();
                }
            });
        }

        if (! Schema::hasTable('battle_participants')) {
            Schema::create('battle_participants', function (Blueprint $table) {
                $table->id();
                $table->foreignId('battle_id')->constrained('battles')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('role', 32);
                $table->unsignedInteger('ships_committed')->default(0);
                $table->unsignedInteger('attack_power')->default(0);
                $table->unsignedInteger('defense_power')->default(0);
                $table->json('loot_applied')->nullable();
                $table->unsignedInteger('effective_power')->nullable();
                $table->timestamp('joined_at')->nullable();
                $table->timestamps();

                $table->unique(['battle_id', 'user_id', 'role']);
            });
        } else {
            Schema::table('battle_participants', function (Blueprint $table) {
                if (! Schema::hasColumn('battle_participants', 'ships_committed')) {
                    $table->unsignedInteger('ships_committed')->default(0);
                }
                if (! Schema::hasColumn('battle_participants', 'attack_power')) {
                    $table->unsignedInteger('attack_power')->default(0);
                }
                if (! Schema::hasColumn('battle_participants', 'defense_power')) {
                    $table->unsignedInteger('defense_power')->default(0);
                }
                if (! Schema::hasColumn('battle_participants', 'loot_applied')) {
                    $table->json('loot_applied')->nullable();
                }
                if (! Schema::hasColumn('battle_participants', 'effective_power')) {
                    $table->unsignedInteger('effective_power')->nullable();
                }
                if (! Schema::hasColumn('battle_participants', 'joined_at')) {
                    $table->timestamp('joined_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('battle_participants');
        Schema::dropIfExists('battles');
        Schema::dropIfExists('game_balance_settings');
    }
};

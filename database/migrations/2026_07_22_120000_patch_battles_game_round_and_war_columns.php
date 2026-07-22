<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('battles')) {
            return;
        }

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
            if (! Schema::hasColumn('battles', 'sector_id')) {
                $table->foreignId('sector_id')->nullable()->constrained('sectors')->nullOnDelete();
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
            if (! Schema::hasColumn('battles', 'defense_deadline_at')) {
                $table->timestamp('defense_deadline_at')->nullable();
            }
            if (! Schema::hasColumn('battles', 'resolves_at')) {
                $table->timestamp('resolves_at')->nullable();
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

        if (Schema::hasColumn('battles', 'game_round_id')) {
            $roundId = DB::table('game_rounds')
                ->where('is_active', true)
                ->orderByDesc('start_at')
                ->value('id');

            if ($roundId === null) {
                $roundId = DB::table('game_rounds')->orderByDesc('start_at')->value('id');
            }

            if ($roundId !== null) {
                DB::table('battles')
                    ->whereNull('game_round_id')
                    ->update(['game_round_id' => $roundId]);
            }
        }

        if (Schema::hasColumn('battles', 'primary_defender_user_id') && Schema::hasColumn('battles', 'defender_user_id')) {
            DB::table('battles')
                ->whereNull('primary_defender_user_id')
                ->whereNotNull('defender_user_id')
                ->update(['primary_defender_user_id' => DB::raw('defender_user_id')]);
        }

        if (Schema::hasColumn('battles', 'created_by_user_id') && Schema::hasColumn('battles', 'attacker_user_id')) {
            DB::table('battles')
                ->whereNull('created_by_user_id')
                ->whereNotNull('attacker_user_id')
                ->update(['created_by_user_id' => DB::raw('attacker_user_id')]);
        }
    }

    public function down(): void
    {
        // Non-destructive patch; leave columns in place on rollback.
    }
};

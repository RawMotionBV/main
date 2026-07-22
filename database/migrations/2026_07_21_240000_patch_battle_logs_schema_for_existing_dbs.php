<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('battle_logs')) {
            Schema::table('battle_logs', function (Blueprint $table) {
                if (! Schema::hasColumn('battle_logs', 'attacker_power')) {
                    $table->unsignedInteger('attacker_power')->nullable()->after('winner_side');
                }
                if (! Schema::hasColumn('battle_logs', 'defender_power')) {
                    $table->unsignedInteger('defender_power')->nullable()->after('attacker_power');
                }
                if (! Schema::hasColumn('battle_logs', 'resolution_note')) {
                    $table->text('resolution_note')->nullable()->after('defender_power');
                }
            });
        }

        if (Schema::hasTable('battle_log_participants')) {
            Schema::table('battle_log_participants', function (Blueprint $table) {
                if (! Schema::hasColumn('battle_log_participants', 'effective_power')) {
                    $table->unsignedInteger('effective_power')->nullable()->after('power_contribution');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('battle_log_participants') && Schema::hasColumn('battle_log_participants', 'effective_power')) {
            Schema::table('battle_log_participants', function (Blueprint $table) {
                $table->dropColumn('effective_power');
            });
        }

        if (Schema::hasTable('battle_logs')) {
            Schema::table('battle_logs', function (Blueprint $table) {
                $columns = array_filter([
                    Schema::hasColumn('battle_logs', 'resolution_note') ? 'resolution_note' : null,
                    Schema::hasColumn('battle_logs', 'defender_power') ? 'defender_power' : null,
                    Schema::hasColumn('battle_logs', 'attacker_power') ? 'attacker_power' : null,
                ]);
                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('player_messages')) {
            Schema::table('player_messages', function (Blueprint $table) {
                if (! Schema::hasColumn('player_messages', 'battle_id')) {
                    $table->foreignId('battle_id')->nullable()->after('related_game_round_id')->constrained('battles')->nullOnDelete();
                }
                if (! Schema::hasColumn('player_messages', 'battle_log_id')) {
                    $table->foreignId('battle_log_id')->nullable()->after('battle_id')->constrained('battle_logs')->nullOnDelete();
                }
                if (! Schema::hasColumn('player_messages', 'combat_alert_type')) {
                    $table->string('combat_alert_type', 48)->nullable()->after('category');
                    $table->unique(['user_id', 'battle_id', 'combat_alert_type'], 'player_messages_battle_alert_unique');
                    $table->index(['user_id', 'read_at', 'category'], 'player_messages_unread_category_idx');
                }
            });
        }

        if (! Schema::hasTable('combat_urgent_alerts')) {
        Schema::create('combat_urgent_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('battle_id')->constrained('battles')->cascadeOnDelete();
            $table->string('combat_alert_type', 48);
            $table->foreignId('player_message_id')->nullable()->constrained('player_messages')->nullOnDelete();
            $table->timestamp('dismissed_at')->nullable();
            $table->timestamps();

                $table->index(['user_id', 'dismissed_at', 'combat_alert_type'], 'cua_user_dismissed_type_idx');
        });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('combat_urgent_alerts');

        Schema::table('player_messages', function (Blueprint $table) {
            if (Schema::hasColumn('player_messages', 'battle_id')) {
                $table->dropUnique('player_messages_battle_alert_unique');
                $table->dropIndex('player_messages_unread_category_idx');
                $table->dropConstrainedForeignId('battle_log_id');
                $table->dropConstrainedForeignId('battle_id');
                $table->dropColumn('combat_alert_type');
            }
        });
    }
};

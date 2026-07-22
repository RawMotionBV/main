<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fleet_strikes', function (Blueprint $table) {
            $table->foreignId('combat_timed_queue_item_id')->nullable()->after('timed_queue_item_id')
                ->constrained('timed_queue_items')->nullOnDelete();
            $table->foreignId('return_timed_queue_item_id')->nullable()->after('combat_timed_queue_item_id')
                ->constrained('timed_queue_items')->nullOnDelete();
            $table->string('combat_outcome', 32)->nullable()->after('status');
            $table->timestamp('combat_resolved_at')->nullable()->after('returns_at');
            $table->json('result_payload')->nullable()->after('meta');
        });

        Schema::table('round_planet_assignments', function (Blueprint $table) {
            if (! Schema::hasColumn('round_planet_assignments', 'meta')) {
                $table->json('meta')->nullable()->after('planet_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('fleet_strikes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('combat_timed_queue_item_id');
            $table->dropConstrainedForeignId('return_timed_queue_item_id');
            $table->dropColumn(['combat_outcome', 'combat_resolved_at', 'result_payload']);
        });

        Schema::table('round_planet_assignments', function (Blueprint $table) {
            if (Schema::hasColumn('round_planet_assignments', 'meta')) {
                $table->dropColumn('meta');
            }
        });
    }
};

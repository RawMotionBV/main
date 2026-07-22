<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sectors', function (Blueprint $table) {
            $table->foreignId('controlling_faction_id')
                ->nullable()
                ->after('is_active')
                ->constrained('factions')
                ->nullOnDelete();
        });

        Schema::table('player_profiles', function (Blueprint $table) {
            $table->timestamp('diplomacy_available_at')->nullable()->after('travel_available_at');
        });
    }

    public function down(): void
    {
        Schema::table('sectors', function (Blueprint $table) {
            $table->dropConstrainedForeignId('controlling_faction_id');
        });

        Schema::table('player_profiles', function (Blueprint $table) {
            $table->dropColumn('diplomacy_available_at');
        });
    }
};

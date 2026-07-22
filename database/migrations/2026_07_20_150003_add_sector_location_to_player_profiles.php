<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('player_profiles', function (Blueprint $table) {
            $table->foreignId('current_sector_id')
                ->nullable()
                ->after('user_id')
                ->constrained('sectors')
                ->nullOnDelete();
            $table->timestamp('travel_available_at')->nullable()->after('mission_available_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('player_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_sector_id');
            $table->dropColumn('travel_available_at');
        });
    }
};

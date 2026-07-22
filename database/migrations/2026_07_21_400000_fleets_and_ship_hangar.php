<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fleets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_round_id')->nullable()->constrained('game_rounds')->nullOnDelete();
            $table->foreignId('planet_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('intended_role', 32)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'game_round_id', 'planet_id']);
        });

        Schema::table('ships', function (Blueprint $table) {
            $table->foreignId('game_round_id')->nullable()->after('user_id')->constrained('game_rounds')->nullOnDelete();
            $table->foreignId('planet_id')->nullable()->after('game_round_id')->constrained()->nullOnDelete();
            $table->foreignId('fleet_id')->nullable()->after('planet_id')->constrained()->nullOnDelete();

            $table->index(['user_id', 'planet_id', 'fleet_id']);
            $table->index(['fleet_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('ships', function (Blueprint $table) {
            $table->dropConstrainedForeignId('fleet_id');
            $table->dropConstrainedForeignId('planet_id');
            $table->dropConstrainedForeignId('game_round_id');
        });

        Schema::dropIfExists('fleets');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('player_faction_reputations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('faction_id')->constrained()->cascadeOnDelete();
            $table->smallInteger('reputation_value')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'faction_id']);
            $table->index(['user_id', 'reputation_value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_faction_reputations');
    }
};

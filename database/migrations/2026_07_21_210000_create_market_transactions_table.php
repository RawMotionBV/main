<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('market_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_round_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sold_resource', 32);
            $table->unsignedBigInteger('sold_amount');
            $table->string('received_resource', 32);
            $table->unsignedBigInteger('received_amount');
            $table->json('rate_snapshot_json');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
            $table->index(['game_round_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('market_transactions');
    }
};

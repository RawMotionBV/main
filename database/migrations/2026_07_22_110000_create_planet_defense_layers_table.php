<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('planet_defense_layers')) {
            return;
        }

        Schema::create('planet_defense_layers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('round_planet_assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('planet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('planet_building_id')->nullable()->constrained()->nullOnDelete();
            $table->string('layer_key', 64);
            $table->string('layer_type', 32);
            $table->string('state', 32)->default('active');
            $table->unsignedInteger('max_hp')->default(100);
            $table->unsignedInteger('current_hp')->default(100);
            $table->unsignedInteger('level')->default(1);
            $table->foreignId('recharge_timed_queue_item_id')->nullable()->constrained('timed_queue_items')->nullOnDelete();
            $table->timestamp('recharges_at')->nullable();
            $table->json('combat_stats')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['round_planet_assignment_id', 'layer_key'], 'pdl_rpa_layer_key_uniq');
            $table->index(['planet_id', 'state'], 'pdl_planet_state_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planet_defense_layers');
    }
};

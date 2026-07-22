<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('encounters', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description');
            $table->string('encounter_type', 64);
            $table->string('danger_level', 32);
            $table->unsignedSmallInteger('enemy_power_base');
            $table->unsignedInteger('reward_credits')->default(0);
            $table->unsignedInteger('reward_iron')->default(0);
            $table->unsignedInteger('reward_crystal')->default(0);
            $table->unsignedInteger('reward_gas')->default(0);
            $table->unsignedInteger('penalty_credits')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encounters');
    }
};

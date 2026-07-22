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
        Schema::create('missions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->unsignedInteger('duration_minutes');
            $table->unsignedInteger('reward_credits')->default(0);
            $table->unsignedInteger('reward_iron')->default(0);
            $table->unsignedInteger('reward_crystal')->default(0);
            $table->unsignedInteger('reward_gas')->default(0);
            $table->string('risk_level', 32);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('missions');
    }
};

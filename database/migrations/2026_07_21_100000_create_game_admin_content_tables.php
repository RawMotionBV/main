<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mining_actions', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('title');
            $table->text('detail');
            $table->string('resource_output_type', 32)->nullable();
            $table->unsignedInteger('production_amount')->default(0);
            $table->unsignedInteger('cooldown_minutes')->default(5);
            $table->unsignedInteger('build_duration_minutes')->default(0);
            $table->unsignedInteger('research_duration_minutes')->default(0);
            $table->unsignedInteger('upgrade_duration_minutes')->default(0);
            $table->unsignedSmallInteger('unlock_commander_level')->default(1);
            $table->json('rewards')->nullable();
            $table->json('costs')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('game_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('group', 64)->index();
            $table->string('label');
            $table->text('description')->nullable();
            $table->string('value_type', 32)->default('integer');
            $table->json('value');
            $table->timestamps();
        });

        Schema::create('game_rounds', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->unsignedTinyInteger('duration_weeks')->default(4);
            $table->string('status', 32)->default('scheduled');
            $table->boolean('is_active')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('is_active');
            $table->index('status');
        });

        Schema::create('ship_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('ship_class')->unique();
            $table->unsignedSmallInteger('max_health')->default(100);
            $table->unsignedSmallInteger('attack')->default(10);
            $table->unsignedSmallInteger('defense')->default(10);
            $table->unsignedSmallInteger('speed')->default(10);
            $table->unsignedInteger('repair_cost_credits')->default(100);
            $table->unsignedInteger('build_duration_minutes')->default(0);
            $table->unsignedInteger('research_duration_minutes')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ship_templates');
        Schema::dropIfExists('game_rounds');
        Schema::dropIfExists('game_settings');
        Schema::dropIfExists('mining_actions');
    }
};

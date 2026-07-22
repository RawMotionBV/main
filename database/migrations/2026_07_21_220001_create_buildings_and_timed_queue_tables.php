<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('building_definitions')) {
            Schema::create('building_definitions', function (Blueprint $table) {
                $table->id();
                $table->string('key', 64)->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->unsignedSmallInteger('max_level')->default(10);
                $table->json('cost_json');
                $table->json('build_seconds');
                $table->json('prerequisites')->nullable();
                $table->json('effects_json')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['is_active', 'sort_order']);
            });
        }

        if (! Schema::hasTable('planet_building_slots')) {
            Schema::create('planet_building_slots', function (Blueprint $table) {
                $table->id();
                $table->foreignId('round_planet_assignment_id')->constrained()->cascadeOnDelete();
                $table->foreignId('planet_id')->constrained()->cascadeOnDelete();
                $table->unsignedSmallInteger('slot_index');
                $table->string('state', 16)->default('empty');
                $table->timestamp('unlocked_at')->nullable();
                $table->timestamps();

                $table->unique(['round_planet_assignment_id', 'slot_index']);
                $table->index(['planet_id', 'state']);
            });
        }

        if (! Schema::hasTable('planet_buildings')) {
            Schema::create('planet_buildings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('round_planet_assignment_id')->constrained()->cascadeOnDelete();
                $table->foreignId('planet_id')->constrained()->cascadeOnDelete();
                $table->foreignId('planet_building_slot_id')->constrained()->cascadeOnDelete();
                $table->foreignId('building_definition_id')->constrained()->cascadeOnDelete();
                $table->unsignedSmallInteger('level')->default(1);
                $table->timestamp('built_at')->useCurrent();
                $table->timestamps();

                $table->unique('planet_building_slot_id');
                $table->index(['round_planet_assignment_id', 'building_definition_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('planet_buildings');
        Schema::dropIfExists('planet_building_slots');
        Schema::dropIfExists('building_definitions');
    }
};

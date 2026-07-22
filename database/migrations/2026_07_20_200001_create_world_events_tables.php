<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('world_events', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('description');
            $table->string('event_type', 32);
            $table->string('scope', 32)->default('global');
            $table->unsignedSmallInteger('weight')->default(10);
            $table->boolean('is_active')->default(true);
            $table->json('effect')->nullable();
            $table->json('choices')->nullable();
            $table->boolean('requires_choice')->default(false);
            $table->unsignedSmallInteger('duration_hours')->default(24);
            $table->timestamps();
        });

        Schema::create('player_world_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('world_event_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('event_type', 32);
            $table->string('status', 32)->default('active');
            $table->json('effect')->nullable();
            $table->string('choice_key')->nullable();
            $table->timestamp('delivered_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'delivered_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_world_events');
        Schema::dropIfExists('world_events');
    }
};

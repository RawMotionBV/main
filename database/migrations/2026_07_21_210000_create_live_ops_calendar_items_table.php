<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_ops_calendar_items', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->nullable()->unique();
            $table->string('type', 64);
            $table->timestamp('start_at');
            $table->timestamp('end_at')->nullable();
            $table->string('status', 32)->default('draft');
            $table->text('description')->nullable();
            $table->text('internal_notes')->nullable();
            $table->boolean('is_internal')->default(false);
            $table->foreignId('game_round_id')->nullable()->constrained('game_rounds')->nullOnDelete();
            $table->foreignId('changelog_release_id')->nullable()->constrained('changelog_releases')->nullOnDelete();
            $table->foreignId('message_campaign_id')->nullable()->constrained('message_campaigns')->nullOnDelete();
            $table->foreignId('world_event_id')->nullable()->constrained('world_events')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['start_at', 'status']);
            $table->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_ops_calendar_items');
    }
};

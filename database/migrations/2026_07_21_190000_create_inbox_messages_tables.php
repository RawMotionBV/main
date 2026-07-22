<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 32);
            $table->string('title');
            $table->text('body');
            $table->string('audience_type', 32);
            $table->json('audience_meta')->nullable();
            $table->unsignedInteger('recipient_count')->default(0);
            $table->timestamp('sent_at');
            $table->timestamps();

            $table->index(['category', 'sent_at']);
        });

        Schema::create('player_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('message_campaign_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('related_support_ticket_id')->nullable()->constrained('support_tickets')->nullOnDelete();
            $table->foreignId('related_game_round_id')->nullable()->constrained('game_rounds')->nullOnDelete();
            $table->string('category', 32);
            $table->string('title');
            $table->text('body');
            $table->boolean('is_urgent')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at']);
            $table->index(['category', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_messages');
        Schema::dropIfExists('message_campaigns');
    }
};

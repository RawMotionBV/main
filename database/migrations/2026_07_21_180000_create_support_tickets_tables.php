<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('game_round_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_admin_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 32);
            $table->string('category', 64);
            $table->string('priority', 32)->default('normal');
            $table->string('status', 32)->default('new');
            $table->string('game_area', 64)->nullable();
            $table->string('subject');
            $table->text('message');
            $table->timestamp('last_player_message_at')->nullable();
            $table->timestamp('last_admin_update_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'status']);
            $table->index(['category', 'priority']);
            $table->index('created_at');
        });

        Schema::create('support_ticket_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_internal')->default(false);
            $table->string('update_type', 32)->default('note');
            $table->string('old_status', 32)->nullable();
            $table->string('new_status', 32)->nullable();
            $table->text('message')->nullable();
            $table->timestamps();

            $table->index(['support_ticket_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_ticket_updates');
        Schema::dropIfExists('support_tickets');
    }
};

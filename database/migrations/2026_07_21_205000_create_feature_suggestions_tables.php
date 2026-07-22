<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('feature_suggestions')) {
            Schema::create('feature_suggestions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('title');
                $table->string('slug')->unique();
                $table->string('summary')->nullable();
                $table->text('description');
                $table->string('category', 64);
                $table->string('status', 32)->default('new');
                $table->unsignedInteger('vote_count')->default(0);
                $table->foreignId('duplicate_of_id')->nullable()->constrained('feature_suggestions')->nullOnDelete();
                $table->string('visibility', 16)->default('public');
                $table->unsignedTinyInteger('admin_priority')->nullable();
                $table->text('admin_notes')->nullable();
                $table->timestamps();

                $table->index(['status', 'visibility']);
                $table->index(['category', 'vote_count']);
                $table->index('created_at');
            });
        }

        if (! Schema::hasTable('feature_suggestion_votes')) {
            Schema::create('feature_suggestion_votes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('feature_suggestion_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['user_id', 'feature_suggestion_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_suggestion_votes');
        Schema::dropIfExists('feature_suggestions');
    }
};

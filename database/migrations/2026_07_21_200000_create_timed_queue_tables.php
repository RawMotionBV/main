<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('research_definitions')) {
            Schema::create('research_definitions', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->string('title');
                $table->text('description')->nullable();
                $table->json('cost_json')->nullable();
                $table->unsignedInteger('build_seconds')->default(60);
                $table->json('prerequisite_research_ids')->nullable();
                $table->json('effect_json')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['is_active', 'sort_order']);
            });
        }

        if (! Schema::hasTable('ship_definitions')) {
            Schema::create('ship_definitions', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->string('name');
                $table->string('ship_class');
                $table->unsignedSmallInteger('max_health')->default(100);
                $table->unsignedSmallInteger('attack')->default(10);
                $table->unsignedSmallInteger('defense')->default(10);
                $table->unsignedSmallInteger('speed')->default(10);
                $table->unsignedInteger('repair_cost_credits')->default(100);
                $table->json('cost_json')->nullable();
                $table->unsignedInteger('build_seconds')->default(120);
                $table->json('prerequisite_research_ids')->nullable();
                $table->foreignId('ship_template_id')->nullable()->constrained('ship_templates')->nullOnDelete();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index('is_active');
            });
        }

        if (! Schema::hasTable('timed_queue_items')) {
            Schema::create('timed_queue_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('game_round_id')->nullable()->constrained('game_rounds')->nullOnDelete();
                $table->string('queue_type', 32);
                $table->string('subject_key', 64);
                $table->unsignedInteger('quantity')->default(1);
                $table->string('status', 32)->default('queued');
                $table->unsignedInteger('position')->default(0);
                $table->json('cost_snapshot')->nullable();
                $table->unsignedInteger('duration_seconds');
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completes_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->json('meta')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'queue_type', 'status']);
                $table->index(['status', 'completes_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('timed_queue_items');
        Schema::dropIfExists('ship_definitions');
        Schema::dropIfExists('research_definitions');
    }
};

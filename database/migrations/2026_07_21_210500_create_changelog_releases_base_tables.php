<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('changelog_releases')) {
            Schema::create('changelog_releases', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('slug')->unique();
                $table->text('body')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();

                $table->index('published_at');
            });
        }

        if (! Schema::hasTable('changelog_change_items')) {
            Schema::create('changelog_change_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('changelog_release_id')->constrained()->cascadeOnDelete();
                $table->string('category', 64);
                $table->string('title')->default('');
                $table->text('body')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['changelog_release_id', 'category', 'sort_order'], 'cci_release_category_sort_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('changelog_change_items');
        Schema::dropIfExists('changelog_releases');
    }
};

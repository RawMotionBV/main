<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_articles', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 500)->nullable();
            $table->longText('body');
            $table->string('content_type', 32)->default('news');
            $table->string('category', 120)->nullable();
            $table->string('status', 16)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->string('featured_image_path')->nullable();
            $table->foreignId('author_user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('changelog_release_id')->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at']);
            $table->index(['content_type', 'status']);
            $table->index('is_featured');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_articles');
    }
};

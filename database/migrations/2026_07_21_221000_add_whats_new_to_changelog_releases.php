<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('changelog_releases')) {
            if (! Schema::hasColumn('changelog_releases', 'show_in_whats_new')) {
                Schema::table('changelog_releases', function (Blueprint $table) {
                    $table->boolean('show_in_whats_new')->default(false);
                });
            }
            if (! Schema::hasColumn('changelog_releases', 'whats_new_summary')) {
                Schema::table('changelog_releases', function (Blueprint $table) {
                    $table->text('whats_new_summary')->nullable();
                });
            }
            if (! Schema::hasColumn('changelog_releases', 'whats_new_highlights')) {
                Schema::table('changelog_releases', function (Blueprint $table) {
                    $table->json('whats_new_highlights')->nullable();
                });
            }
        }

        if (! Schema::hasTable('whats_new_acknowledgements')) {
            Schema::create('whats_new_acknowledgements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('changelog_release_id')->constrained()->cascadeOnDelete();
                $table->timestamp('dismissed_at');
                $table->timestamps();

                $table->unique(['user_id', 'changelog_release_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whats_new_acknowledgements');

        if (Schema::hasTable('changelog_releases')) {
            Schema::table('changelog_releases', function (Blueprint $table) {
                $columns = array_filter([
                    Schema::hasColumn('changelog_releases', 'show_in_whats_new') ? 'show_in_whats_new' : null,
                    Schema::hasColumn('changelog_releases', 'whats_new_summary') ? 'whats_new_summary' : null,
                    Schema::hasColumn('changelog_releases', 'whats_new_highlights') ? 'whats_new_highlights' : null,
                ]);
                if ($columns !== []) {
                    $table->dropColumn(array_values($columns));
                }
            });
        }
    }
};

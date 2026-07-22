<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('changelog_releases', function (Blueprint $table) {
            $table->string('version_label', 64)->nullable()->after('title');
            $table->date('release_date')->nullable()->after('version_label');
            $table->text('summary')->nullable()->after('release_date');
            $table->string('status', 16)->default('draft')->after('summary');
            $table->text('known_issues')->nullable()->after('published_at');
            $table->foreignId('created_by_user_id')->nullable()->after('known_issues')->constrained('users')->nullOnDelete();
            $table->index(['status', 'release_date']);
        });

        foreach (DB::table('changelog_releases')->orderBy('id')->get() as $row) {
            $publishedAt = $row->published_at ?? null;
            $releaseDate = $publishedAt ? date('Y-m-d', strtotime((string) $publishedAt)) : now()->toDateString();

            DB::table('changelog_releases')->where('id', $row->id)->update([
                'version_label' => $row->version_label ?? ('v'.$row->id),
                'release_date' => $releaseDate,
                'status' => $publishedAt ? 'published' : 'draft',
            ]);
        }

        if (Schema::hasTable('feature_suggestions')) {
            Schema::table('changelog_change_items', function (Blueprint $table) {
                $table->foreignId('feature_suggestion_id')->nullable()->after('sort_order')->constrained('feature_suggestions')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('changelog_change_items', 'feature_suggestion_id')) {
            Schema::table('changelog_change_items', function (Blueprint $table) {
                $table->dropConstrainedForeignId('feature_suggestion_id');
            });
        }

        Schema::table('changelog_releases', function (Blueprint $table) {
            $table->dropIndex(['status', 'release_date']);
            $table->dropConstrainedForeignId('created_by_user_id');
            $table->dropColumn(['version_label', 'release_date', 'summary', 'status', 'known_issues']);
        });
    }
};

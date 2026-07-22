<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('research_categories')) {
            Schema::create('research_categories', function (Blueprint $table) {
                $table->id();
                $table->string('key', 64)->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('research_definitions') && ! Schema::hasColumn('research_definitions', 'research_category_id')) {
            Schema::table('research_definitions', function (Blueprint $table) {
                $table->foreignId('research_category_id')
                    ->nullable()
                    ->after('description')
                    ->constrained('research_categories')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasTable('research_prerequisites')) {
            Schema::create('research_prerequisites', function (Blueprint $table) {
                $table->id();
                $table->foreignId('research_id')
                    ->constrained('research_definitions')
                    ->cascadeOnDelete();
                $table->foreignId('prerequisite_id')
                    ->constrained('research_definitions')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['research_id', 'prerequisite_id'], 'research_prereq_pair_unique');
            });
        }

        if (Schema::hasTable('research_definitions') && Schema::hasColumn('research_definitions', 'prerequisite_research_ids')) {
            $rows = DB::table('research_definitions')->get(['id', 'prerequisite_research_ids']);
            foreach ($rows as $row) {
                $ids = json_decode($row->prerequisite_research_ids ?? '[]', true);
                if (! is_array($ids)) {
                    continue;
                }
                foreach ($ids as $prerequisiteId) {
                    $prerequisiteId = (int) $prerequisiteId;
                    if ($prerequisiteId <= 0 || $prerequisiteId === (int) $row->id) {
                        continue;
                    }
                    DB::table('research_prerequisites')->insertOrIgnore([
                        'research_id' => (int) $row->id,
                        'prerequisite_id' => $prerequisiteId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('research_prerequisites');

        if (Schema::hasTable('research_definitions') && Schema::hasColumn('research_definitions', 'research_category_id')) {
            Schema::table('research_definitions', function (Blueprint $table) {
                $table->dropConstrainedForeignId('research_category_id');
            });
        }

        Schema::dropIfExists('research_categories');
    }
};

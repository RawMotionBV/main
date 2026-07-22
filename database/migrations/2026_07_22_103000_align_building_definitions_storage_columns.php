<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Align older building_definitions tables with the model used by economy/defense buildings.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('building_definitions')) {
            return;
        }

        if (! Schema::hasColumn('building_definitions', 'build_seconds')) {
            Schema::table('building_definitions', function (Blueprint $table) {
                $table->json('build_seconds')->nullable()->after('cost_json');
            });
        }

        if (! Schema::hasColumn('building_definitions', 'prerequisites')) {
            Schema::table('building_definitions', function (Blueprint $table) {
                $after = Schema::hasColumn('building_definitions', 'build_seconds') ? 'build_seconds' : 'cost_json';
                $table->json('prerequisites')->nullable()->after($after);
            });
        }

        if (! Schema::hasColumn('building_definitions', 'sort_order')) {
            Schema::table('building_definitions', function (Blueprint $table) {
                $table->unsignedSmallInteger('sort_order')->default(0)->after('is_active');
            });
        }

        if (Schema::hasColumn('building_definitions', 'is_active')
            && Schema::hasColumn('building_definitions', 'sort_order')
            && ! $this->hasIndex('building_definitions', 'building_definitions_is_active_sort_order_index')
        ) {
            Schema::table('building_definitions', function (Blueprint $table) {
                $table->index(['is_active', 'sort_order']);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('building_definitions')) {
            return;
        }

        if ($this->hasIndex('building_definitions', 'building_definitions_is_active_sort_order_index')) {
            Schema::table('building_definitions', function (Blueprint $table) {
                $table->dropIndex(['is_active', 'sort_order']);
            });
        }

        Schema::table('building_definitions', function (Blueprint $table) {
            $drops = [];
            foreach (['sort_order', 'prerequisites', 'build_seconds'] as $column) {
                if (Schema::hasColumn('building_definitions', $column)) {
                    $drops[] = $column;
                }
            }
            if ($drops !== []) {
                $table->dropColumn($drops);
            }
        });
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        foreach (Schema::getIndexes($table) as $index) {
            if (($index['name'] ?? null) === $indexName) {
                return true;
            }
        }

        return false;
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('player_round_scores')) {
            Schema::table('player_round_scores', function (Blueprint $table) {
                if (! Schema::hasColumn('player_round_scores', 'points')) {
                    $table->integer('points')->default(0)->after('user_id');
                }
                if (! Schema::hasColumn('player_round_scores', 'base_points')) {
                    $table->integer('base_points')->default(0)->after('points');
                }
                if (! Schema::hasColumn('player_round_scores', 'score')) {
                    $table->unsignedBigInteger('score')->default(0)->after('base_points');
                }
            });

            if (Schema::hasColumn('player_round_scores', 'score') && Schema::hasColumn('player_round_scores', 'points')) {
                DB::table('player_round_scores')
                    ->where('points', 0)
                    ->update([
                        'points' => DB::raw('score'),
                    ]);
            }
        }

        if (Schema::hasTable('research_definitions')) {
            Schema::table('research_definitions', function (Blueprint $table) {
                if (! Schema::hasColumn('research_definitions', 'title') && Schema::hasColumn('research_definitions', 'name')) {
                    $table->string('title')->nullable()->after('key');
                } elseif (! Schema::hasColumn('research_definitions', 'title')) {
                    $table->string('title')->nullable()->after('key');
                }
                if (! Schema::hasColumn('research_definitions', 'description')) {
                    $table->text('description')->nullable();
                }
                if (! Schema::hasColumn('research_definitions', 'sort_order')) {
                    $table->unsignedSmallInteger('sort_order')->default(0);
                }
                if (! Schema::hasColumn('research_definitions', 'prerequisite_research_ids')) {
                    $table->json('prerequisite_research_ids')->nullable();
                }
                if (! Schema::hasColumn('research_definitions', 'effect_json')) {
                    $table->json('effect_json')->nullable();
                }
            });

            if (Schema::hasColumn('research_definitions', 'title') && Schema::hasColumn('research_definitions', 'name')) {
                DB::table('research_definitions')
                    ->whereNull('title')
                    ->update(['title' => DB::raw('`name`')]);
            }
        }

        if (Schema::hasTable('ship_definitions')) {
            Schema::table('ship_definitions', function (Blueprint $table) {
                if (! Schema::hasColumn('ship_definitions', 'prerequisite_research_ids')) {
                    $table->json('prerequisite_research_ids')->nullable();
                }
                if (! Schema::hasColumn('ship_definitions', 'ship_template_id')) {
                    if (Schema::hasTable('ship_templates')) {
                        $table->foreignId('ship_template_id')->nullable()->constrained('ship_templates')->nullOnDelete();
                    }
                }
            });
        }
    }

    public function down(): void
    {
        // Non-destructive patch; leave columns in place on rollback.
    }
};

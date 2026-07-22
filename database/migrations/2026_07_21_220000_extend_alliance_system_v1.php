<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('alliances')) {
            Schema::table('alliances', function (Blueprint $table) {
                if (! Schema::hasColumn('alliances', 'slug')) {
                    $table->string('slug')->nullable()->after('name');
                }
                if (! Schema::hasColumn('alliances', 'description')) {
                    $table->text('description')->nullable()->after('slug');
                }
                if (! Schema::hasColumn('alliances', 'member_count')) {
                    $table->unsignedSmallInteger('member_count')->default(0)->after('motto');
                }
                if (! Schema::hasColumn('alliances', 'max_members')) {
                    $table->unsignedSmallInteger('max_members')->default(20)->after('member_count');
                }
                if (! Schema::hasColumn('alliances', 'status')) {
                    $table->string('status', 32)->default('pending')->after('max_members');
                }
                if (! Schema::hasColumn('alliances', 'activated_at')) {
                    $table->timestamp('activated_at')->nullable()->after('status');
                }
            });
        }

        if (Schema::hasTable('alliance_members') && ! Schema::hasColumn('alliance_members', 'game_round_id')) {
            Schema::table('alliance_members', function (Blueprint $table) {
                $table->foreignId('game_round_id')->nullable()->after('alliance_id')->constrained()->cascadeOnDelete();
            });

            Schema::table('alliance_members', function (Blueprint $table) {
                $table->unique(['user_id', 'game_round_id']);
            });
        }

        if (Schema::hasTable('alliance_round_activations')) {
            Schema::table('alliance_round_activations', function (Blueprint $table) {
                if (! Schema::hasColumn('alliance_round_activations', 'amount_cents')) {
                    $table->unsignedInteger('amount_cents')->default(999)->after('game_round_id');
                }
                if (! Schema::hasColumn('alliance_round_activations', 'currency')) {
                    $table->string('currency', 3)->default('EUR')->after('amount_cents');
                }
                if (! Schema::hasColumn('alliance_round_activations', 'status')) {
                    $table->string('status', 32)->default('pending')->after('currency');
                }
                if (! Schema::hasColumn('alliance_round_activations', 'paid_at')) {
                    $table->timestamp('paid_at')->nullable()->after('status');
                }
                if (! Schema::hasColumn('alliance_round_activations', 'payment_reference')) {
                    $table->string('payment_reference')->nullable()->after('paid_at');
                }
            });
        } elseif (Schema::hasTable('alliances')) {
            Schema::create('alliance_round_activations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('alliance_id')->constrained()->cascadeOnDelete();
                $table->foreignId('game_round_id')->constrained()->cascadeOnDelete();
                $table->unsignedInteger('amount_cents')->default(999);
                $table->string('currency', 3)->default('EUR');
                $table->string('status', 32)->default('pending');
                $table->timestamp('paid_at')->nullable();
                $table->string('payment_reference')->nullable();
                $table->timestamp('activated_at')->nullable();
                $table->boolean('next_round_fee_waived')->default(false);
                $table->timestamps();

                $table->unique(['alliance_id', 'game_round_id']);
            });
        }

        if (Schema::hasTable('alliance_support_troops') && ! Schema::hasColumn('alliance_support_troops', 'game_round_id')) {
            Schema::table('alliance_support_troops', function (Blueprint $table) {
                $table->foreignId('game_round_id')->nullable()->after('alliance_id')->constrained()->cascadeOnDelete();
            });

        }

        if (Schema::hasTable('player_round_scores') && ! Schema::hasTable('player_round_score_events')) {
            Schema::create('player_round_score_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('player_round_score_id')->constrained()->cascadeOnDelete();
                $table->integer('delta');
                $table->string('reason', 128);
                $table->json('meta')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('alliance_support_troops') && Schema::hasColumn('alliance_support_troops', 'game_round_id')) {
            Schema::table('alliance_support_troops', function (Blueprint $table) {
                $table->dropConstrainedForeignId('game_round_id');
            });
        }

        if (Schema::hasTable('alliance_members') && Schema::hasColumn('alliance_members', 'game_round_id')) {
            Schema::table('alliance_members', function (Blueprint $table) {
                $table->dropUnique(['user_id', 'game_round_id']);
                $table->dropConstrainedForeignId('game_round_id');
            });
        }

        if (Schema::hasTable('alliances')) {
            Schema::table('alliances', function (Blueprint $table) {
                foreach (['slug', 'description', 'member_count', 'max_members', 'status', 'activated_at'] as $column) {
                    if (Schema::hasColumn('alliances', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_rounds', function (Blueprint $table) {
            $table->unsignedSmallInteger('sequence')->default(1)->after('id');
            $table->timestamp('rolled_over_at')->nullable()->after('notes');
        });

        DB::table('game_rounds')->where('status', 'ended')->update(['status' => 'completed']);

        Schema::create('game_round_archives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_round_id')->constrained()->cascadeOnDelete();
            $table->foreignId('triggered_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at');
            $table->json('summary');
            $table->json('reset_report');
            $table->timestamps();

            $table->unique('game_round_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_round_archives');
        Schema::table('game_rounds', function (Blueprint $table) {
            $table->dropColumn(['sequence', 'rolled_over_at']);
        });
    }
};

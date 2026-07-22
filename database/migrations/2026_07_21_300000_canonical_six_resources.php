<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('player_resources', function (Blueprint $table) {
            $table->unsignedBigInteger('iridium')->default(0)->after('iron');
            $table->unsignedBigInteger('uranium')->default(0)->after('iridium');
            $table->unsignedBigInteger('sulfur')->default(0)->after('uranium');
            $table->unsignedBigInteger('electricity')->default(0)->after('gas');
        });

        if (Schema::hasColumn('player_resources', 'crystal')) {
            DB::table('player_resources')->orderBy('id')->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('player_resources')->where('id', $row->id)->update([
                        'iridium' => (int) ($row->iridium ?? 0) + (int) ($row->crystal ?? 0),
                        'electricity' => (int) ($row->electricity ?? 0) + (int) ($row->credits ?? 0),
                    ]);
                }
            });
        }

        Schema::table('player_resources', function (Blueprint $table) {
            if (Schema::hasColumn('player_resources', 'credits')) {
                $table->dropColumn('credits');
            }
            if (Schema::hasColumn('player_resources', 'crystal')) {
                $table->dropColumn('crystal');
            }
        });
    }

    public function down(): void
    {
        Schema::table('player_resources', function (Blueprint $table) {
            $table->unsignedBigInteger('credits')->default(0)->after('user_id');
            $table->unsignedBigInteger('crystal')->default(0)->after('iron');
        });

        DB::table('player_resources')->orderBy('id')->chunkById(200, function ($rows): void {
            foreach ($rows as $row) {
                DB::table('player_resources')->where('id', $row->id)->update([
                    'credits' => (int) ($row->electricity ?? 0),
                    'crystal' => (int) ($row->iridium ?? 0),
                ]);
            }
        });

        Schema::table('player_resources', function (Blueprint $table) {
            $table->dropColumn(['iridium', 'uranium', 'sulfur', 'electricity']);
        });
    }
};

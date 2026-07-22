<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('game_balance_setting_revisions')) {
            return;
        }

        Schema::create('game_balance_setting_revisions', function (Blueprint $table) {
            $table->id();
            $table->string('key');
            $table->json('previous_value')->nullable();
            $table->json('new_value');
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['key', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_balance_setting_revisions');
    }
};

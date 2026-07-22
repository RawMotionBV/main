<?php

namespace App\Console\Commands;

use App\Support\GameAdminSchema;
use Database\Seeders\AdminContentSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SetupGameAdminCommand extends Command
{
    protected $signature = 'galactic:setup-admin {--seed : Seed default mining ops, settings, rounds, and ship templates}';

    protected $description = 'Create admin CMS tables (mining ops, settings, rounds, ship templates)';

    public function handle(): int
    {
        $migration = '2026_07_21_100000_create_game_admin_content_tables';
        $missing = GameAdminSchema::missingTables();

        if ($missing !== [] && $missing !== GameAdminSchema::TABLES && ! DB::table('migrations')->where('migration', $migration)->exists()) {
            $this->warn('Removing incomplete admin tables from a failed migration…');
            Schema::dropIfExists('ship_templates');
            Schema::dropIfExists('game_rounds');
            Schema::dropIfExists('game_settings');
            Schema::dropIfExists('mining_actions');
        }

        $this->info('Running admin content migration…');

        $this->call('migrate', [
            '--path' => 'database/migrations/2026_07_21_100000_create_game_admin_content_tables.php',
            '--force' => true,
        ]);

        if (GameAdminSchema::isReady()) {
            $this->info('Admin tables are ready.');
        } else {
            $this->error('Some tables are still missing: '.implode(', ', GameAdminSchema::missingTables()));

            return self::FAILURE;
        }

        if ($this->option('seed')) {
            $this->info('Seeding admin content…');
            $this->call('db:seed', [
                '--class' => AdminContentSeeder::class,
                '--force' => true,
            ]);
        } else {
            $this->line('Tip: run with --seed to load default settings and content.');
        }

        return self::SUCCESS;
    }
}

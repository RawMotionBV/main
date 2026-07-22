<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\WorldEventService;
use Illuminate\Console\Command;

class DeliverWorldBriefingCommand extends Command
{
    protected $signature = 'game:deliver-briefing {user? : User ID or email}';

    protected $description = 'Deliver a random world briefing to a commander (testing)';

    public function handle(WorldEventService $worldEventService): int
    {
        $key = $this->argument('user');

        $user = $key
            ? User::query()->where('id', $key)->orWhere('email', $key)->first()
            : User::query()->whereHas('playerProfile')->first();

        if ($user === null) {
            $this->error('No user found.');

            return self::FAILURE;
        }

        $instance = $worldEventService->forceDeliverRandom($user);

        if ($instance === null) {
            $this->error('No world events seeded. Run: php artisan db:seed --class=WorldEventSeeder');

            return self::FAILURE;
        }

        $this->info(sprintf('Delivered “%s” to %s (#%d).', $instance->title, $user->email, $user->id));

        return self::SUCCESS;
    }
}

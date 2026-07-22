<?php

namespace App\Listeners;

use App\Services\PlayerSetupService;
use Illuminate\Auth\Events\Registered;

class SetupPlayerGame
{
    public function __construct(
        private PlayerSetupService $playerSetup,
    ) {}

    /**
     * Handle the event.
     */
    public function handle(Registered $event): void
    {
        $this->playerSetup->setup($event->user);
    }
}

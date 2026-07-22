<?php

namespace App\Services\GameTick;

interface GameTickProcessor
{
    public function name(): string;

    /**
     * @return array{processed: int, skipped: int, errors: int}
     */
    public function run(): array;
}

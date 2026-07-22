<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('game:tick')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('game:round-lifecycle')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('timed-queue:process-due')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('battles:resolve-due')
    ->everyMinute()
    ->withoutOverlapping();

<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Safe storage junk every 24 hours (chrome temps, cache, views, logs — never uploads / rar).
Schedule::command('storage:cleanup')->daily()->withoutOverlapping();

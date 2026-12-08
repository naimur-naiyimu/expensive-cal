<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('pfm:process-recurrences')->hourly()->withoutOverlapping();
Schedule::command('pfm:cleanup-expired-exports')->daily()->withoutOverlapping();

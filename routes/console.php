<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('siaka:backup-database')->dailyAt('02:00')->onOneServer();
Schedule::command('siaka:archive-activity-logs --execute --days=730')->monthlyOn(1, '03:00')->onOneServer();

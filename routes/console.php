<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('wa:prune-events', ['--days' => 30])->dailyAt('03:10');
Schedule::command('queue:work --stop-when-empty --max-jobs=1000 --tries=3 --timeout=60')->everyMinute()->withoutOverlapping();

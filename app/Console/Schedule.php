<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Schedule extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Fetch messages every hour
        $schedule->command('app:wa-fetch-messages')
            ->hourly()
            ->timezone('Asia/Karachi')
            ->withoutOverlapping();

        // Prune old webhook events daily
        $schedule->command('wa:prune-events', ['--days' => 30])
            ->daily()
            ->timezone('Asia/Karachi');

        // Queue worker - run every minute, processing jobs until stopped
        // Using --max-jobs=1000 to ensure workers eventually restart and release locks
        // Clear mutex before starting to prevent stuck locks
        $schedule->command('queue:work --stop-when-empty --max-jobs=1000 --tries=3 --timeout=60')
            ->everyMinute()
            ->timezone('Asia/Karachi')
            ->withoutOverlapping()
            ->onOneServer();
    }
}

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

        // Queue worker - run every minute for up to 5 minutes
        $schedule->command('queue:work --stop-when-empty --max-time=300')
            ->everyMinute()
            ->timezone('Asia/Karachi')
            ->withoutOverlapping();
    }
}

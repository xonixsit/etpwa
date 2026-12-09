<?php

namespace App\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

class ConsoleServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Define scheduled tasks
        $schedule = $this->app->make(Schedule::class);
        
        // Fetch messages every hour
        $schedule->command('app:wa-fetch-messages')
            ->hourly()
            ->timezone('Asia/Karachi')
            ->withoutOverlapping();

        // Prune old webhook events daily
        $schedule->command('wa:prune-events', ['--days' => 30])
            ->daily()
            ->timezone('Asia/Karachi');
    }
}

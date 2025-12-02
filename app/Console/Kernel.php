<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        // Run recurrence generator once per day at 02:00 (São Paulo time handled by app timezone)
        $schedule->command('expenses:generate-recurring')->dailyAt('02:00');
        // Cancel expired Asaas links every 15 minutes
        $schedule->command('asaas:cancel-expired-links')->everyFifteenMinutes();
        // Update expired estimates status every 15 minutes
        $schedule->job(\App\Jobs\UpdateExpiredEstimates::class)->everyFifteenMinutes();
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}

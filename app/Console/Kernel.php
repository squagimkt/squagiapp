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
        
        // Generate recurring invoices every 15 minutes for faster creation (with lock to prevent duplicates)
        $schedule->command('invoices:generate-recurring')
            ->everyFifteenMinutes()
            ->withoutOverlapping();
        
        // Cancel expired Asaas links every 15 minutes
        $schedule->command('asaas:cancel-expired-links')->everyFifteenMinutes();
        
        // Update expired estimates status every 15 minutes
        $schedule->command('update-expired-estimates')->everyFifteenMinutes();
        
        // Send expiring invoices webhook daily at 10 AM São Paulo time
        $schedule->command('webhook:send-expiring-invoices')
            ->dailyAt('10:00')
            ->timezone('America/Sao_Paulo')
            ->withoutOverlapping()
            ->onSuccess(function () {
                \Illuminate\Support\Facades\Log::info('✅ Webhook de faturas vencendo enviado com sucesso');
            })
            ->onFailure(function () {
                \Illuminate\Support\Facades\Log::error('❌ Erro ao enviar webhook de faturas vencendo');
            });
        
        // Send expiring estimates webhook daily at 10 AM São Paulo time
        $schedule->command('webhook:send-expiring-estimates')
            ->dailyAt('10:00')
            ->timezone('America/Sao_Paulo')
            ->withoutOverlapping()
            ->onSuccess(function () {
                \Illuminate\Support\Facades\Log::info('✅ Webhook de orçamentos expirando enviado com sucesso');
            })
            ->onFailure(function () {
                \Illuminate\Support\Facades\Log::error('❌ Erro ao enviar webhook de orçamentos expirando');
            });
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}

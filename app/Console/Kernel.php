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
        
        // Generate recurring invoices every 5 minutes for faster creation (with lock to prevent duplicates)
        $schedule->command('invoices:generate-recurring')
            ->everyFiveMinutes()
            ->withoutOverlapping();
        
        // Cancel expired Asaas links every 5 minutes
        $schedule->command('asaas:cancel-expired-links')->everyFiveMinutes();
        
        // Update expired estimates status every 5 minutes
        $schedule->command('update-expired-estimates')->everyFiveMinutes();
        
        // Send reminders every minute (verifica e envia lembretes via webhook)
        $schedule->command('reminders:send')
            ->everyMinute()
            ->withoutOverlapping();
        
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

        // Cancel services waiting_payment > 24h without invoice - every hour
        $schedule->job(\App\Jobs\CancelExpiredWaitingPaymentServicesJob::class)
            ->hourly()
            ->withoutOverlapping();

        // Cancel expired 50/50 invoices and linked services - every hour
        $schedule->job(\App\Jobs\CancelExpiredInvoiceAndServiceJob::class)
            ->hourly()
            ->withoutOverlapping();

        // Create second 50/50 invoice when service is completed - every 30 minutes
        $schedule->job(\App\Jobs\CreateSecondInvoiceWhenServiceCompletedJob::class)
            ->everyThirtyMinutes()
            ->withoutOverlapping();
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}

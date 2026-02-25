<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TestCronRoute extends Command
{
    protected $signature = 'test:cron-complete';
    protected $description = 'Test complete cron execution with reminders';

    public function handle()
    {
        $this->info('=== TESTE COMPLETO DO CRON ===');
        $this->newLine();

        $output = [];

        // 1. Verificar lembretes
        $this->info('1️⃣  Testando comando de lembretes...');
        try {
            \Illuminate\Support\Facades\Artisan::call('reminders:send');
            $output['reminders:send'] = 'OK';
            $this->line('   ✅ Lembretes verificados');
        } catch (\Exception $e) {
            $output['reminders:send'] = 'ERROR: ' . $e->getMessage();
            $this->error('   ❌ Erro: ' . $e->getMessage());
        }

        $this->newLine();
        $this->info('2️⃣  Verificando logs...');
        
        // Mostrar últimas linhas do log
        $logFile = storage_path('logs/laravel.log');
        if (file_exists($logFile)) {
            $lines = array_slice(file($logFile), -10);
            foreach ($lines as $line) {
                if (strpos($line, 'reminder') !== false || strpos($line, 'Lembrete') !== false) {
                    $this->line('   ' . trim($line));
                }
            }
        }

        $this->newLine();
        $this->info('✅ Teste concluído!');
        $this->line('');
        return 0;
    }
}

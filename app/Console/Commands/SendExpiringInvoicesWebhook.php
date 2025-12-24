<?php

namespace App\Console\Commands;

use App\Services\Webhooks\ScheduledWebhookService;
use Illuminate\Console\Command;

class SendExpiringInvoicesWebhook extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'webhook:send-expiring-invoices
                            {--dry-run : Executar sem realmente enviar}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Enviar webhook com faturas vencendo em 7 dias ou vencidas';

    /**
     * Execute the console command.
     */
    public function handle(ScheduledWebhookService $service): int
    {
        if ($this->option('dry-run')) {
            $this->info('🔍 Modo de teste (dry-run) - nenhum webhook será enviado');
        }

        $this->info('📤 Enviando webhook de faturas vencendo...');

        $result = $service->sendExpiringInvoices();

        if ($result['success']) {
            $this->info("✅ Sucesso: {$result['message']}");
            $this->info("📊 Faturas encontradas: {$result['invoices_count']}");
            if ($result['invoices_count'] > 0) {
                $this->info("💰 Valor total: R$ " . number_format($result['total_amount'], 2, ',', '.'));
            }
            return self::SUCCESS;
        } else {
            $this->error("❌ Erro: {$result['message']}");
            return self::FAILURE;
        }
    }
}

<?php

namespace App\Console\Commands;

use App\Models\WebhookLog;
use Illuminate\Console\Command;

class CheckWebhookLogs extends Command
{
    protected $signature = 'check:webhook-logs {type?}';
    protected $description = 'Verificar logs de webhook';

    public function handle()
    {
        $type = $this->argument('type') ?: 'all';

        $this->info('=== VERIFICAR LOGS DE WEBHOOK ===');
        $this->newLine();

        $query = WebhookLog::latest()
            ->limit(20);

        if ($type !== 'all') {
            $query->where('event_type', $type);
        }

        $logs = $query->get();

        if ($logs->isEmpty()) {
            $this->warn('Nenhum log de webhook encontrado');
            return;
        }

        $this->info("Total de logs: {$logs->count()}");
        $this->newLine();

        foreach ($logs as $log) {
            $statusEmoji = $log->status === 'delivered' ? '✅' : '❌';
            $eventLabel = match($log->event_type) {
                'reminder' => '🔔 LEMBRETE',
                'invoice' => '📋 FATURA',
                'estimate' => '📊 ORÇAMENTO',
                default => '📌 ' . strtoupper($log->event_type),
            };

            $this->line("{$statusEmoji} {$eventLabel} | ID: {$log->id} | Status: {$log->status}");
            $this->line("   Data: {$log->created_at} | HTTP: {$log->http_code}");
            
            if ($log->error_message) {
                $this->line("   ❌ Erro: {$log->error_message}");
            }
            
            if ($log->entity_type && $log->entity_id) {
                $this->line("   Entidade: {$log->entity_type}#{$log->entity_id}");
            }
            
            $this->newLine();
        }
    }
}

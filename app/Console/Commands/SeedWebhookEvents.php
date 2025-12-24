<?php

namespace App\Console\Commands;

use App\Models\WebhookEvent;
use Illuminate\Console\Command;

class SeedWebhookEvents extends Command
{
    protected $signature = 'webhooks:seed-events';
    protected $description = 'Semear eventos de webhook padrão';

    public function handle()
    {
        $events = [
            // Invoice events
            [
                'key' => 'invoice.created',
                'name' => 'Fatura Criada',
                'description' => 'Disparado quando uma fatura é criada',
                'entity_type' => 'Invoice',
                'action' => 'created',
            ],
            [
                'key' => 'invoice.updated',
                'name' => 'Fatura Atualizada',
                'description' => 'Disparado quando uma fatura é atualizada',
                'entity_type' => 'Invoice',
                'action' => 'updated',
            ],
            [
                'key' => 'invoice.deleted',
                'name' => 'Fatura Deletada',
                'description' => 'Disparado quando uma fatura é deletada',
                'entity_type' => 'Invoice',
                'action' => 'deleted',
            ],
            [
                'key' => 'invoice.status_changed',
                'name' => 'Status da Fatura Alterado',
                'description' => 'Disparado quando o status da fatura muda',
                'entity_type' => 'Invoice',
                'action' => 'status_changed',
            ],
            // Estimate events
            [
                'key' => 'estimate.created',
                'name' => 'Orçamento Criado',
                'description' => 'Disparado quando um orçamento é criado',
                'entity_type' => 'Estimate',
                'action' => 'created',
            ],
            [
                'key' => 'estimate.updated',
                'name' => 'Orçamento Atualizado',
                'description' => 'Disparado quando um orçamento é atualizado',
                'entity_type' => 'Estimate',
                'action' => 'updated',
            ],
            [
                'key' => 'estimate.deleted',
                'name' => 'Orçamento Deletado',
                'description' => 'Disparado quando um orçamento é deletado',
                'entity_type' => 'Estimate',
                'action' => 'deleted',
            ],
            [
                'key' => 'estimate.accepted',
                'name' => 'Orçamento Aceito',
                'description' => 'Disparado quando um orçamento é aceito',
                'entity_type' => 'Estimate',
                'action' => 'status_changed',
            ],
            // Payment events
            [
                'key' => 'payment.received',
                'name' => 'Pagamento Recebido',
                'description' => 'Disparado quando um pagamento é recebido',
                'entity_type' => 'Payment',
                'action' => 'payment_received',
            ],
            [
                'key' => 'payment.failed',
                'name' => 'Pagamento Falhou',
                'description' => 'Disparado quando um pagamento falha',
                'entity_type' => 'Payment',
                'action' => 'payment_received',
            ],
        ];

        foreach ($events as $event) {
            WebhookEvent::updateOrCreate(
                ['key' => $event['key']],
                $event
            );
        }

        $this->info('✓ Eventos de webhook foram seeded com sucesso!');
        return 0;
    }
}

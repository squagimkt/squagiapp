<?php

namespace Database\Seeders;

use App\Models\WebhookEvent;
use Illuminate\Database\Seeder;

class WebhookEventSeeder extends Seeder
{
    public function run(): void
    {
        $events = [
            // Invoice Events
            [
                'key' => 'invoice.created',
                'name' => 'Fatura Criada',
                'description' => 'Disparado quando uma nova fatura é criada no sistema',
                'entity_type' => 'Invoice',
                'action' => 'created',
                'is_active' => true,
            ],
            [
                'key' => 'invoice.updated',
                'name' => 'Fatura Atualizada',
                'description' => 'Disparado quando uma fatura é modificada',
                'entity_type' => 'Invoice',
                'action' => 'updated',
                'is_active' => true,
            ],
            [
                'key' => 'invoice.deleted',
                'name' => 'Fatura Deletada',
                'description' => 'Disparado quando uma fatura é deletada',
                'entity_type' => 'Invoice',
                'action' => 'deleted',
                'is_active' => true,
            ],
            [
                'key' => 'invoice.status_changed',
                'name' => 'Status da Fatura Alterado',
                'description' => 'Disparado quando o status da fatura muda (ex: pending > paid)',
                'entity_type' => 'Invoice',
                'action' => 'status_changed',
                'is_active' => true,
            ],
            [
                'key' => 'invoice.expiring',
                'name' => 'Fatura Vencendo',
                'description' => 'Disparado diariamente às 10h para faturas que venceram ou vencerão nos próximos 7 dias',
                'entity_type' => 'Invoice',
                'action' => 'expiring',
                'is_active' => true,
            ],
            [
                'key' => 'invoice.sent_manual',
                'name' => 'Fatura Enviada Manualmente',
                'description' => 'Disparado quando uma fatura é enviada manualmente para o cliente',
                'entity_type' => 'Invoice',
                'action' => 'sent_manual',
                'is_active' => true,
            ],
            [
                'key' => 'invoices.expiring',
                'name' => 'Faturas Vencendo (Agregado)',
                'description' => 'Disparado diariamente às 10h com lista de faturas vencendo ou vencidas',
                'entity_type' => 'Invoice',
                'action' => 'expiring_aggregate',
                'is_active' => true,
            ],
            // Estimate Events
            [
                'key' => 'estimate.created',
                'name' => 'Orçamento Criado',
                'description' => 'Disparado quando um novo orçamento é criado',
                'entity_type' => 'Estimate',
                'action' => 'created',
                'is_active' => true,
            ],
            [
                'key' => 'estimate.updated',
                'name' => 'Orçamento Atualizado',
                'description' => 'Disparado quando um orçamento é modificado',
                'entity_type' => 'Estimate',
                'action' => 'updated',
                'is_active' => true,
            ],
            [
                'key' => 'estimate.deleted',
                'name' => 'Orçamento Deletado',
                'description' => 'Disparado quando um orçamento é deletado',
                'entity_type' => 'Estimate',
                'action' => 'deleted',
                'is_active' => true,
            ],
            [
                'key' => 'estimate.accepted',
                'name' => 'Orçamento Aceito',
                'description' => 'Disparado quando um orçamento é aceito (convertido em fatura)',
                'entity_type' => 'Estimate',
                'action' => 'status_changed',
                'is_active' => true,
            ],
            [
                'key' => 'estimate.rejected',
                'name' => 'Orçamento Rejeitado',
                'description' => 'Disparado quando um orçamento é rejeitado',
                'entity_type' => 'Estimate',
                'action' => 'rejected',
                'is_active' => true,
            ],
            [
                'key' => 'estimate.expiring',
                'name' => 'Orçamento Vencendo',
                'description' => 'Disparado diariamente às 10h para orçamentos que vencerão hoje ou nos próximos 7 dias',
                'entity_type' => 'Estimate',
                'action' => 'expiring',
                'is_active' => true,
            ],
            [
                'key' => 'estimate.sent_manual',
                'name' => 'Orçamento Enviado Manualmente',
                'description' => 'Disparado quando um orçamento é enviado manualmente para o cliente',
                'entity_type' => 'Estimate',
                'action' => 'sent_manual',
                'is_active' => true,
            ],
            [
                'key' => 'estimates.expiring',
                'name' => 'Orçamentos Expirando (Agregado)',
                'description' => 'Disparado diariamente às 10h com lista de orçamentos expirando ou expirados',
                'entity_type' => 'Estimate',
                'action' => 'expiring_aggregate',
                'is_active' => true,
            ],
            // Payment Events
            [
                'key' => 'payment.received',
                'name' => 'Pagamento Recebido',
                'description' => 'Disparado quando um pagamento é recebido com sucesso',
                'entity_type' => 'Payment',
                'action' => 'payment_received',
                'is_active' => true,
            ],
            [
                'key' => 'payment.failed',
                'name' => 'Pagamento Falhado',
                'description' => 'Disparado quando um pagamento falha',
                'entity_type' => 'Payment',
                'action' => 'failed',
                'is_active' => true,
            ],
            [
                'key' => 'payment.refunded',
                'name' => 'Pagamento Reembolsado',
                'description' => 'Disparado quando um pagamento é reembolsado',
                'entity_type' => 'Payment',
                'action' => 'refunded',
                'is_active' => true,
            ],
        ];

        foreach ($events as $event) {
            WebhookEvent::updateOrCreate(
                ['key' => $event['key']],
                $event
            );
        }

        $this->command->info('✓ ' . count($events) . ' eventos de webhook foram seeded com sucesso!');
    }
}

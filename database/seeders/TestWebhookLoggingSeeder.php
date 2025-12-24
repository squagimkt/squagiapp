<?php

namespace Database\Seeders;

use App\Models\Webhook;
use App\Models\WebhookLog;
use Illuminate\Database\Seeder;

class TestWebhookLoggingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        echo "\n=== TESTE DE LOGGING DE WEBHOOK ===\n\n";

        // 1. Verificar se webhook existe
        echo "1. Verificando webhook do sistema...\n";
        $webhook = Webhook::where('name', 'Sistema')->first();

        if (!$webhook) {
            echo "❌ Webhook não encontrado!\n";
            return;
        }

        echo "✅ Webhook encontrado: {$webhook->name} (ID: {$webhook->id})\n\n";

        // 2. Simular entrega bem-sucedida
        echo "2. Simulando entrega bem-sucedida de webhook...\n";
        $log = WebhookLog::create([
            'webhook_id' => $webhook->id,
            'event' => 'invoice.created',
            'event_type' => 'invoice.created',
            'payload' => ['test' => 'data'],
            'status' => 'pending',
            'attempt' => 1,
            'entity_type' => 'Invoice',
            'entity_id' => 1,
        ]);

        echo "   Webhook Log ID: {$log->id}\n";

        // Marcar como entregue
        $log->markAsDelivered(200, ['status' => 'received']);
        echo "✅ Webhook marcado como entregue\n\n";

        // 3. Verificar se ActivityLog foi criado
        echo "3. Verificando registros em ActivityLog...\n";
        $activityLogs = \App\Models\ActivityLog::where('user_type', 'webhook')
            ->where('model_type', 'Webhook')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        if ($activityLogs->count() > 0) {
            echo "✅ Encontrados " . $activityLogs->count() . " registros de webhook em ActivityLog\n";
            echo "\nÚltimo registro:\n";
            $last = $activityLogs->first();
            echo "   Action: {$last->action}\n";
            echo "   Description: {$last->description}\n";
            echo "   Category: {$last->category}\n";
            echo "   Related Model: {$last->related_model_type} #{$last->related_model_id}\n";

            if ($last->meta->count() > 0) {
                echo "\n   Metadata:\n";
                foreach ($last->meta as $m) {
                    echo "      - {$m->key}: {$m->value}\n";
                }
            }
        } else {
            echo "❌ Nenhum registro encontrado em ActivityLog!\n";
        }

        echo "\n";

        // 4. Simular falha
        echo "4. Simulando falha de webhook...\n";
        $log2 = WebhookLog::create([
            'webhook_id' => $webhook->id,
            'event' => 'invoice.updated',
            'event_type' => 'invoice.updated',
            'payload' => ['test' => 'data'],
            'status' => 'pending',
            'attempt' => 1,
            'entity_type' => 'Invoice',
            'entity_id' => 2,
        ]);

        $log2->markAsFailed('Connection timeout', 500);
        echo "✅ Webhook marcado como falhado\n\n";

        // 5. Verificar se novo registro foi criado
        echo "5. Verificando novo registro em ActivityLog...\n";
        $allFailureLogs = \App\Models\ActivityLog::where('user_type', 'webhook')
            ->whereIn('action', ['failed', 'updated'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        if ($allFailureLogs->count() > 0) {
            echo "✅ Encontrados " . $allFailureLogs->count() . " registros recentes\n";
            foreach ($allFailureLogs as $failureLog) {
                echo "\n   - Action: {$failureLog->action}\n";
                echo "     Description: {$failureLog->description}\n";

                if ($failureLog->meta->count() > 0) {
                    echo "     Metadata:\n";
                    foreach ($failureLog->meta as $m) {
                        echo "        - {$m->key}: {$m->value}\n";
                    }
                }
            }
        } else {
            echo "❌ Nenhum registro de falha/update encontrado!\n";
        }

        echo "\n=== TESTE CONCLUÍDO ===\n\n";
    }
}

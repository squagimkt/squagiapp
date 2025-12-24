<?php

namespace App\Traits;

use App\Models\ActivityLog;
use App\Models\ActivityLogMeta;

/**
 * Trait para registrar atividades de webhook em ActivityLog
 * Permite rastrear todas as entregas, falhas e retentativas de webhooks
 */
trait LogsWebhookActivity
{
    /**
     * Registrar entrega bem-sucedida de webhook
     */
    public function logWebhookDelivery(
        string $eventKey,
        string $entityType,
        ?int $entityId = null,
        int $httpCode = 200,
        ?array $responseData = null
    ): ActivityLog {
        $description = "Webhook '{$eventKey}' entregue com sucesso para {$entityType}" . ($entityId ? " #{$entityId}" : "");

        $log = ActivityLog::create([
            'user_id' => null,
            'user_type' => 'webhook',
            'company_id' => auth()->user()?->company?->id,
            'action' => 'sent', // Usar 'sent' para entregas de webhook
            'model_type' => 'Webhook',
            'model_id' => $this->id ?? null,
            'related_model_type' => $entityType,
            'related_model_id' => $entityId,
            'category' => 'notification',
            'description' => $description,
            'ip_address' => '127.0.0.1', // Webhook é sistema, não tem IP de origem
            'user_agent' => 'Webhook-Dispatcher/1.0',
        ]);

        // Armazenar metadados de entrega
        $metadata = [
            'webhook_event' => $eventKey,
            'webhook_id' => $this->id ?? null,
            'http_code' => (string)$httpCode,
            'delivery_status' => 'success',
            'entity_type' => $entityType,
            'entity_id' => $entityId ? (string)$entityId : null,
            'timestamp' => now()->toIso8601String(),
        ];

        if ($responseData) {
            $metadata['response_body'] = json_encode($responseData);
        }

        foreach ($metadata as $key => $value) {
            if ($value !== null) {
                ActivityLogMeta::create([
                    'activity_log_id' => $log->id,
                    'key' => $key,
                    'value' => $value,
                ]);
            }
        }

        return $log;
    }

    /**
     * Registrar falha de entrega de webhook
     */
    public function logWebhookFailure(
        string $eventKey,
        string $entityType,
        ?int $entityId = null,
        string $error = '',
        ?int $httpCode = null,
        int $attempt = 1
    ): ActivityLog {
        $description = "Webhook '{$eventKey}' falhou ao enviar para {$entityType}" . ($entityId ? " #{$entityId}" : "");
        if ($attempt > 1) {
            $description .= " (tentativa {$attempt})";
        }
        if ($error && strlen($error) < 100) {
            $description .= ": {$error}";
        }

        $log = ActivityLog::create([
            'user_id' => null,
            'user_type' => 'webhook',
            'company_id' => auth()->user()?->company?->id,
            'action' => 'failed', // Usar 'failed' para falhas
            'model_type' => 'Webhook',
            'model_id' => $this->id ?? null,
            'related_model_type' => $entityType,
            'related_model_id' => $entityId,
            'category' => 'notification',
            'description' => $description,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Webhook-Dispatcher/1.0',
        ]);

        // Armazenar metadados de falha
        $metadata = [
            'webhook_event' => $eventKey,
            'webhook_id' => $this->id ?? null,
            'delivery_status' => 'failed',
            'error_message' => strlen($error) > 500 ? substr($error, 0, 500) : $error,
            'http_code' => $httpCode ? (string)$httpCode : 'null',
            'attempt' => (string)$attempt,
            'entity_type' => $entityType,
            'entity_id' => $entityId ? (string)$entityId : null,
            'timestamp' => now()->toIso8601String(),
        ];

        foreach ($metadata as $key => $value) {
            if ($value !== null && $value !== 'null') {
                ActivityLogMeta::create([
                    'activity_log_id' => $log->id,
                    'key' => $key,
                    'value' => $value,
                ]);
            }
        }

        return $log;
    }

    /**
     * Registrar retentativa de webhook
     */
    public function logWebhookRetry(
        string $eventKey,
        string $entityType,
        ?int $entityId = null,
        int $attempt = 1
    ): ActivityLog {
        $description = "Webhook '{$eventKey}' agendado para retentativa (tentativa {$attempt})";

        $log = ActivityLog::create([
            'user_id' => null,
            'user_type' => 'webhook',
            'company_id' => auth()->user()?->company?->id,
            'action' => 'updated', // Usar 'updated' para retentativas
            'model_type' => 'Webhook',
            'model_id' => $this->id ?? null,
            'related_model_type' => $entityType,
            'related_model_id' => $entityId,
            'category' => 'notification',
            'description' => $description,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Webhook-Dispatcher/1.0',
        ]);

        // Armazenar metadados de retry
        $metadata = [
            'webhook_event' => $eventKey,
            'webhook_id' => $this->id ?? null,
            'delivery_status' => 'retrying',
            'attempt' => (string)$attempt,
            'entity_type' => $entityType,
            'entity_id' => $entityId ? (string)$entityId : null,
            'timestamp' => now()->toIso8601String(),
        ];

        foreach ($metadata as $key => $value) {
            if ($value !== null) {
                ActivityLogMeta::create([
                    'activity_log_id' => $log->id,
                    'key' => $key,
                    'value' => $value,
                ]);
            }
        }

        return $log;
    }
}

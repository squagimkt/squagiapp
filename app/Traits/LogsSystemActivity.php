<?php

namespace App\Traits;

use App\Models\ActivityLog;

/**
 * Trait for logging system-wide events that don't come from user actions
 * (e.g., webhooks, scheduled jobs, API responses)
 */
trait LogsSystemActivity
{
    /**
     * Log a system activity (for webhooks, jobs, external events)
     */
    public function logSystemActivity(
        string $action,
        string $modelType,
        ?int $modelId = null,
        string $category = 'integracao',
        string $description = '',
        ?string $relatedModelType = null,
        ?int $relatedModelId = null
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => null,
            'user_type' => 'system',
            'company_id' => auth()->user()?->company?->id,
            'action' => $action,
            'model_type' => $modelType,
            'model_id' => $modelId,
            'related_model_type' => $relatedModelType,
            'related_model_id' => $relatedModelId,
            'category' => $category,
            'description' => $description ?: "Ação do sistema: {$action}",
            'ip_address' => request()?->ip() ?? '127.0.0.1',
            'user_agent' => request()?->userAgent() ?? 'system',
        ]);
    }

    /**
     * Log webhook event
     */
    public function logWebhookEvent(
        string $provider,
        string $event,
        ?int $relatedModelId = null,
        ?string $relatedModelType = null,
        array $webhookData = []
    ): ActivityLog {
        $description = "Webhook de {$provider}: {$event}";
        
        $log = $this->logSystemActivity(
            action: 'webhook',
            modelType: 'Webhook',
            category: 'integracao',
            description: $description,
            relatedModelType: $relatedModelType,
            relatedModelId: $relatedModelId
        );

        // Store webhook metadata if needed
        if (!empty($webhookData)) {
            \App\Models\ActivityLogMeta::create([
                'activity_log_id' => $log->id,
                'key' => 'webhook_data',
                'value' => json_encode($webhookData),
            ]);
        }

        return $log;
    }
}

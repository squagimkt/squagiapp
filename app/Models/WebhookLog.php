<?php

namespace App\Models;

use App\Traits\LogsWebhookActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebhookLog extends Model
{
    use LogsWebhookActivity;

    protected $fillable = [
        'webhook_id',
        'event',
        'event_type',
        'payload',
        'status',
        'attempt',
        'http_code',
        'response',
        'error',
        'sent_at',
        'next_retry_at',
        'entity_type',
        'entity_id',
    ];

    protected $casts = [
        'payload' => 'array',
        'response' => 'array',
        'sent_at' => 'datetime',
        'next_retry_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function webhook(): BelongsTo
    {
        return $this->belongsTo(Webhook::class);
    }

    /**
     * Scope para logs pendentes
     */
    public function scopePending($query)
    {
        return $query->whereIn('status', ['pending', 'retrying']);
    }

    /**
     * Scope para logs de um webhook específico
     */
    public function scopeForWebhook($query, $webhookId)
    {
        return $query->where('webhook_id', $webhookId);
    }

    /**
     * Scope para logs de um tipo de evento
     */
    public function scopeForEventType($query, $eventType)
    {
        return $query->where('event_type', $eventType);
    }

    /**
     * Marcar como entregue
     */
    public function markAsDelivered(int $httpCode, ?array $response = null): void
    {
        $this->update([
            'status' => 'delivered',
            'http_code' => $httpCode,
            'response' => $response,
            'sent_at' => now(),
        ]);

        // Atualizar webhook com sucesso
        $this->webhook->update([
            'last_triggered_at' => now(),
            'total_delivered' => $this->webhook->total_delivered + 1,
            'consecutive_failures' => 0,
        ]);

        // Registrar entrega em ActivityLog
        $this->webhook->logWebhookDelivery(
            eventKey: $this->event,
            entityType: $this->entity_type,
            entityId: $this->entity_id,
            httpCode: $httpCode,
            responseData: $response
        );
    }

    /**
     * Marcar como falhado
     */
    public function markAsFailed(string $error, ?int $httpCode = null): void
    {
        $nextRetry = null;
        $newStatus = 'failed';
        $currentAttempt = $this->attempt ?? 1;

        if ($currentAttempt < ($this->webhook->max_retries ?? 3)) {
            $newStatus = 'retrying';
            $retryDelay = ($this->webhook->retry_delay ?? 300) * $currentAttempt; // Backoff exponencial
            $nextRetry = now()->addSeconds($retryDelay);
        }

        $this->update([
            'status' => $newStatus,
            'error' => $error,
            'http_code' => $httpCode,
            'next_retry_at' => $nextRetry,
            'attempt' => $currentAttempt, // Garantir que attempt nunca é null
        ]);

        // Atualizar webhook com falha
        $webhook = $this->webhook;
        $webhook->increment('total_failed');
        $webhook->increment('consecutive_failures');
        $webhook->update(['last_failed_at' => now()]);

        // Desativar webhook se muitos erros consecutivos
        if ($webhook->consecutive_failures >= 5) {
            $webhook->update(['status' => 'disabled']);
        }

        // Registrar falha em ActivityLog
        if ($newStatus === 'retrying') {
            $webhook->logWebhookRetry(
                eventKey: $this->event,
                entityType: $this->entity_type,
                entityId: $this->entity_id,
                attempt: $currentAttempt + 1
            );
        } else {
            $webhook->logWebhookFailure(
                eventKey: $this->event,
                entityType: $this->entity_type,
                entityId: $this->entity_id,
                error: $error,
                httpCode: $httpCode,
                attempt: $currentAttempt
            );
        }
    }

    /**
     * Retentar envio
     */
    public function retry(): void
    {
        $this->increment('attempt');
        $this->update([
            'status' => 'pending',
            'next_retry_at' => null,
        ]);
    }
}

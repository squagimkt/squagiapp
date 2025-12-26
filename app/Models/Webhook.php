<?php

namespace App\Models;

use App\Traits\LogsWebhookActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Webhook extends Model
{
    use SoftDeletes, LogsWebhookActivity;

    protected $fillable = [
        'ulid',
        'name',
        'description',
        'url',
        'secret',
        'status',
        'max_retries',
        'retry_delay',
        'last_triggered_at',
        'last_failed_at',
        'consecutive_failures',
        'total_delivered',
        'total_failed',
        'headers',
        'metadata',
    ];

    protected $casts = [
        'headers' => 'array',
        'metadata' => 'array',
        'last_triggered_at' => 'datetime',
        'last_failed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->ulid)) {
                $model->ulid = \Illuminate\Support\Str::ulid();
            }
        });
    }

    /**
     * Relacionamento com logs
     */
    public function logs(): HasMany
    {
        return $this->hasMany(WebhookLog::class);
    }

    /**
     * Scope para webhooks ativos
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope para webhooks de um evento específico
     * DEPRECATED: Webhook agora é global, não precisa de eventos específicos
     */
    public function scopeForEvent($query, $eventKey)
    {
        // Retorna webhooks ativos (sem filtrar por evento)
        return $query->active();
    }

    /**
     * Verificar se está inscrito em um evento
     * DEPRECATED: Webhook agora é global
     */
    public function isSubscribedTo(string $eventKey): bool
    {
        return true; // Webhook global sempre está subscrito
    }

    /**
     * Inscrever em um evento
     * DEPRECATED: Webhook agora é global
     */
    public function subscribeTo(string $eventKey): self
    {
        return $this; // Nada a fazer, webhook é global
    }

    /**
     * Desinscrever de um evento
     * DEPRECATED: Webhook agora é global
     */
    public function unsubscribeFrom(string $eventKey): self
    {
        return $this; // Nada a fazer, webhook é global
    }

    /**
     * Obter últimos logs
     */
    public function getRecentLogs(int $limit = 10)
    {
        return $this->logs()
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Obter estatísticas de entrega
     */
    public function getDeliveryStats(): array
    {
        return [
            'total_delivered' => $this->total_delivered,
            'total_failed' => $this->total_failed,
            'consecutive_failures' => $this->consecutive_failures,
            'success_rate' => $this->total_delivered + $this->total_failed > 0 
                ? round(($this->total_delivered / ($this->total_delivered + $this->total_failed)) * 100, 2)
                : 0,
            'last_triggered_at' => $this->last_triggered_at,
            'last_failed_at' => $this->last_failed_at,
        ];
    }

    /**
     * Re-habilitar webhook desabilitado
     */
    public function reactivate(): self
    {
        $this->update([
            'status' => 'active',
            'consecutive_failures' => 0,
        ]);
        return $this;
    }
}

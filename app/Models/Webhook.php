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
        'events',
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
        'events' => 'array',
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
     */
    public function scopeForEvent($query, $eventKey)
    {
        return $query->active()
            ->whereJsonContains('events', $eventKey);
    }

    /**
     * Verificar se está inscrito em um evento
     */
    public function isSubscribedTo(string $eventKey): bool
    {
        return collect($this->events ?? [])->contains($eventKey);
    }

    /**
     * Inscrever em um evento
     */
    public function subscribeTo(string $eventKey): self
    {
        $events = $this->events ?? [];
        if (!in_array($eventKey, $events)) {
            $events[] = $eventKey;
            $this->update(['events' => $events]);
        }
        return $this;
    }

    /**
     * Desinscrever de um evento
     */
    public function unsubscribeFrom(string $eventKey): self
    {
        $events = collect($this->events ?? [])
            ->reject(fn($event) => $event === $eventKey)
            ->values()
            ->toArray();
        
        $this->update(['events' => $events]);
        return $this;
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

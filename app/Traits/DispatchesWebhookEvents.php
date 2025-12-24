<?php

namespace App\Traits;

use App\Events\Webhooks\InvoiceCreated;
use App\Events\Webhooks\InvoiceUpdated;
use App\Events\Webhooks\InvoiceDeleted;
use App\Events\Webhooks\EstimateCreated;
use App\Events\Webhooks\EstimateUpdated;
use App\Events\Webhooks\EstimateDeleted;
use App\Events\Webhooks\PaymentReceived;
use App\Events\Webhooks\PaymentFailed;

trait DispatchesWebhookEvents
{
    /**
     * Boot trait to dispatch webhook events
     */
    protected static function bootDispatchesWebhookEvents()
    {
        static::created(function ($model) {
            $model->dispatchWebhookEvent('created');
        });

        static::updated(function ($model) {
            $model->dispatchWebhookEvent('updated');
        });

        static::deleted(function ($model) {
            $model->dispatchWebhookEvent('deleted');
        });
    }

    /**
     * Dispatch webhook event based on model and action
     */
    protected function dispatchWebhookEvent($action)
    {
        $class = class_basename($this);
        $event = match ($class . '::' . $action) {
            'Invoice::created' => InvoiceCreated::class,
            'Invoice::updated' => InvoiceUpdated::class,
            'Invoice::deleted' => InvoiceDeleted::class,
            'Estimate::created' => EstimateCreated::class,
            'Estimate::updated' => EstimateUpdated::class,
            'Estimate::deleted' => EstimateDeleted::class,
            default => null,
        };

        if ($event) {
            event(new $event($this));
        }
    }

    /**
     * Disparar evento de pagamento recebido
     */
    public function dispatchPaymentReceivedEvent()
    {
        event(new PaymentReceived($this));
    }

    /**
     * Disparar evento de pagamento falhado
     */
    public function dispatchPaymentFailedEvent()
    {
        event(new PaymentFailed($this));
    }
}

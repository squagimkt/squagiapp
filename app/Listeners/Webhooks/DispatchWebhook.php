<?php

namespace App\Listeners\Webhooks;

use App\Events\Webhooks\WebhookEvent;
use App\Services\Webhooks\WebhookDispatcher;

class DispatchWebhook
{
    public function __construct(private WebhookDispatcher $dispatcher) {}

    public function handle(WebhookEvent $event): void
    {
        $this->dispatcher->dispatch(
            eventKey: $event->eventKey,
            entityType: $event->entityType,
            entityId: $event->entityId,
            payload: $event->payload
        );
    }
}

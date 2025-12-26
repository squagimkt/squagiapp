<?php

namespace App\Events\Webhooks;

class InvoiceUpdated extends WebhookEvent
{
    public function __construct($invoice)
    {
        // This event is disabled and not dispatched
        // See: app/Traits/DispatchesWebhookEvents.php
        parent::__construct(
            eventKey: 'invoice.updated',
            entityType: 'Invoice',
            entityId: $invoice->id,
            payload: []
        );
    }
}

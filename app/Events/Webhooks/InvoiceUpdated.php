<?php

namespace App\Events\Webhooks;

class InvoiceUpdated extends WebhookEvent
{
    public function __construct($invoice)
    {
        $dispatcher = app(\App\Services\Webhooks\WebhookDispatcher::class);
        
        parent::__construct(
            eventKey: 'invoice.updated',
            entityType: 'Invoice',
            entityId: $invoice->id,
            payload: $dispatcher::buildInvoicePayload($invoice)
        );
    }
}

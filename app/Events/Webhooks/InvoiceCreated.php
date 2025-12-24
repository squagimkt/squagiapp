<?php

namespace App\Events\Webhooks;

class InvoiceCreated extends WebhookEvent
{
    public function __construct($invoice)
    {
        // Eager-load items before building payload
        $invoice->load('items');
        
        $dispatcher = app(\App\Services\Webhooks\WebhookDispatcher::class);
        
        parent::__construct(
            eventKey: 'invoice.created',
            entityType: 'Invoice',
            entityId: $invoice->id,
            payload: $dispatcher::buildInvoicePayload($invoice)
        );
    }
}

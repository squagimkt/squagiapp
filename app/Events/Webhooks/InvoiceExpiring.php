<?php

namespace App\Events\Webhooks;

class InvoiceExpiring extends WebhookEvent
{
    public function __construct($invoice, $daysUntilExpiry)
    {
        $dispatcher = app(\App\Services\Webhooks\WebhookDispatcher::class);
        
        parent::__construct(
            eventKey: 'invoice.expiring',
            entityType: 'Invoice',
            entityId: $invoice->id,
            payload: $dispatcher::buildInvoiceExpiringPayload($invoice, $daysUntilExpiry)
        );
    }
}

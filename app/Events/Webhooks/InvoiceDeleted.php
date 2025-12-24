<?php

namespace App\Events\Webhooks;

class InvoiceDeleted extends WebhookEvent
{
    public function __construct($invoice)
    {
        parent::__construct(
            eventKey: 'invoice.deleted',
            entityType: 'Invoice',
            entityId: $invoice->id,
            payload: [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'deleted_at' => now()->toIso8601String(),
            ]
        );
    }
}

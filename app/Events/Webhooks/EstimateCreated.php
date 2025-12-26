<?php

namespace App\Events\Webhooks;

class EstimateCreated extends WebhookEvent
{
    public function __construct($estimate)
    {
        // This event is disabled and not dispatched
        // See: app/Traits/DispatchesWebhookEvents.php
        parent::__construct(
            eventKey: 'estimate.created',
            entityType: 'Estimate',
            entityId: $estimate->id,
            payload: []
        );
    }
}
}

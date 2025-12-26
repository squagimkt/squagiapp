<?php

namespace App\Events\Webhooks;

class EstimateUpdated extends WebhookEvent
{
    public function __construct($estimate)
    {
        // This event is disabled and not dispatched
        // See: app/Traits/DispatchesWebhookEvents.php
        parent::__construct(
            eventKey: 'estimate.updated',
            entityType: 'Estimate',
            entityId: $estimate->id,
            payload: []
        );
    }
}

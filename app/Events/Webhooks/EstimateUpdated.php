<?php

namespace App\Events\Webhooks;

class EstimateUpdated extends WebhookEvent
{
    public function __construct($estimate)
    {
        $dispatcher = app(\App\Services\Webhooks\WebhookDispatcher::class);
        
        parent::__construct(
            eventKey: 'estimate.updated',
            entityType: 'Estimate',
            entityId: $estimate->id,
            payload: $dispatcher::buildEstimatePayload($estimate)
        );
    }
}

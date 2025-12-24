<?php

namespace App\Events\Webhooks;

class EstimateCreated extends WebhookEvent
{
    public function __construct($estimate)
    {
        // Eager-load items before building payload
        $estimate->load('estimateItems');
        
        $dispatcher = app(\App\Services\Webhooks\WebhookDispatcher::class);
        
        parent::__construct(
            eventKey: 'estimate.created',
            entityType: 'Estimate',
            entityId: $estimate->id,
            payload: $dispatcher::buildEstimatePayload($estimate)
        );
    }
}

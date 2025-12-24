<?php

namespace App\Events\Webhooks;

class EstimateExpiring extends WebhookEvent
{
    public function __construct($estimate, $daysUntilExpiry)
    {
        $dispatcher = app(\App\Services\Webhooks\WebhookDispatcher::class);
        
        parent::__construct(
            eventKey: 'estimate.expiring',
            entityType: 'Estimate',
            entityId: $estimate->id,
            payload: $dispatcher::buildEstimateExpiringPayload($estimate, $daysUntilExpiry)
        );
    }
}

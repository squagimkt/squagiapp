<?php

namespace App\Events\Webhooks;

class EstimateDeleted extends WebhookEvent
{
    public function __construct($estimate)
    {
        parent::__construct(
            eventKey: 'estimate.deleted',
            entityType: 'Estimate',
            entityId: $estimate->id,
            payload: [
                'id' => $estimate->id,
                'number' => $estimate->number,
                'deleted_at' => now()->toIso8601String(),
            ]
        );
    }
}

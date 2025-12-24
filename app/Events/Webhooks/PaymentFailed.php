<?php

namespace App\Events\Webhooks;

class PaymentFailed extends WebhookEvent
{
    public function __construct($payment)
    {
        $dispatcher = app(\App\Services\Webhooks\WebhookDispatcher::class);
        
        parent::__construct(
            eventKey: 'payment.failed',
            entityType: 'Payment',
            entityId: $payment->id,
            payload: $dispatcher::buildPaymentPayload($payment)
        );
    }
}

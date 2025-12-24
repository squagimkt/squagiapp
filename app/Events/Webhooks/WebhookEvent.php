<?php

namespace App\Events\Webhooks;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

abstract class WebhookEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $eventKey,
        public readonly string $entityType,
        public readonly int $entityId,
        public readonly array $payload,
    ) {}
}

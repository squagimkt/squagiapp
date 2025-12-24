<?php

namespace App\Console\Commands;

use App\Services\Webhooks\WebhookDispatcher;
use Illuminate\Console\Command;

class RetryFailedWebhooks extends Command
{
    protected $signature = 'webhooks:retry {--max=100 : Número máximo de webhooks a retentar}';
    protected $description = 'Retentar webhooks pendentes';

    public function handle(WebhookDispatcher $dispatcher)
    {
        $count = $dispatcher->retryPending();

        if ($count > 0) {
            $this->info("✓ {$count} webhooks foram enfileirados para retry");
        } else {
            $this->info('Nenhum webhook pendente para retry');
        }

        return 0;
    }
}

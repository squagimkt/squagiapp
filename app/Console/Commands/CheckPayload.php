<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\WebhookLog;

class CheckPayload extends Command
{
    protected $signature = 'webhook:check-payload {id=1}';
    protected $description = 'Check webhook payload structure';

    public function handle()
    {
        $logId = $this->argument('id');
        $log = WebhookLog::find($logId);

        if (!$log) {
            $log = WebhookLog::latest()->first();
        }

        if (!$log) {
            $this->error("❌ No webhook logs found!");
            return 1;
        }

        $this->line("Webhook Log ID: {$log->id}");
        $this->line("Event: {$log->event}");
        $this->line("Payload type: " . gettype($log->payload));
        $this->line("\nPayload content:");
        $this->line(json_encode($log->payload, JSON_PRETTY_PRINT));

        return 0;
    }
}

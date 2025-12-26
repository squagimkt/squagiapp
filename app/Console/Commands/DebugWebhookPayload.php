<?php

namespace App\Console\Commands;

use App\Models\WebhookLog;
use Illuminate\Console\Command;

class DebugWebhookPayload extends Command
{
    protected $signature = 'webhook:debug-payload';
    protected $description = 'Debug webhook payload structure';

    public function handle()
    {
        $logs = WebhookLog::where('event_type', 'invoices.expiring')
            ->orderBy('id', 'desc')
            ->take(10)
            ->get();

        $this->line("\n=== WebhookLog Records for invoices.expiring ===");
        $this->line("Total: " . $logs->count());

        foreach ($logs as $log) {
            $this->line("\n--- Log ID: {$log->id} ---");
            $this->line("Event Type: {$log->event_type}");
            $this->line("Entity Type: {$log->entity_type}");
            $this->line("Entity ID: {$log->entity_id}");
            $this->line("Status: {$log->status}");
            $this->line("Created At: {$log->created_at}");
            
            if ($log->payload) {
                $payload = $log->payload;
                $this->line("Payload Event: " . ($payload['event'] ?? 'N/A'));
                $this->line("Payload Entity Type: " . ($payload['entity_type'] ?? 'N/A'));
                $this->line("Payload Entity ID: " . ($payload['entity_id'] ?? 'N/A'));
                
                // Check if data is array of invoices or single invoice
                if (isset($payload['data'])) {
                    if (is_array($payload['data'])) {
                        if (isset($payload['data'][0]) && is_array($payload['data'][0])) {
                            $this->line("❌ CONSOLIDATED: Array of " . count($payload['data']) . " invoices");
                        } else {
                            $this->line("✓ INDIVIDUAL: Single invoice (ID: " . ($payload['data']['id'] ?? 'N/A') . ")");
                        }
                    }
                }
            }
        }

        $this->line("\n\n=== Summary ===");
        $totalLogs = WebhookLog::where('event_type', 'invoices.expiring')->count();
        $this->line("Total logs: {$totalLogs}");
        
        // Count individual invoices mentioned
        $invoiceIds = [];
        foreach ($logs as $log) {
            if ($log->entity_id) {
                $invoiceIds[$log->entity_id] = $log->entity_id;
            }
        }
        
        $this->line("Unique invoices: " . count($invoiceIds));
        if (count($invoiceIds) > 0) {
            $this->line("Invoice IDs: " . implode(", ", array_keys($invoiceIds)));
        }
    }
}

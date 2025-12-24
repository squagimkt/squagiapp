<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Estimate;
use App\Models\WebhookLog;
use Illuminate\Support\Facades\DB;

class TestWebhookDispatch extends Command
{
    protected $signature = 'webhook:test';
    protected $description = 'Test webhook dispatch';

    public function handle()
    {
        $this->info('=== Testing Webhook Dispatch via Artisan ===');

        $webhookCountBefore = WebhookLog::count();
        $this->line("WebhookLogs before: $webhookCountBefore");

        DB::beginTransaction();
        try {
            $this->info('Creating estimate...');
            
            $estimate = Estimate::create([
                'company_id' => 1,
                'user_company_id' => 1,
                'status' => 'pending',
                'hash' => bin2hex(random_bytes(12)),
                'subtotal' => 100,
                'total_tax' => 10,
                'total' => 110,
                'date' => now(),
                'duedate' => now()->addDays(7),
            ]);
            
            $this->line("✅ Estimate created: ID {$estimate->id}");
            
            // Check if listeners are registered
            $dispatcher = app('events');
            $listeners = $dispatcher->getRawListeners();
            $estimateListeners = count($listeners[\App\Events\Webhooks\EstimateCreated::class] ?? []);
            $this->line("EstimateCreated listeners registered: $estimateListeners");
            
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error("Error: " . $e->getMessage());
            $this->error($e->getTraceAsString());
            return 1;
        }

        sleep(2);

        $webhookCountAfter = WebhookLog::count();
        $newLogs = $webhookCountAfter - $webhookCountBefore;

        $this->line("\nWebhookLogs after: $webhookCountAfter");
        $this->line("New logs created: $newLogs");
        
        // Show what logs were created
        if ($newLogs > 0) {
            $newLogIds = WebhookLog::orderByDesc('id')->limit($newLogs)->pluck('id')->toArray();
            $this->line("New log IDs: " . implode(', ', $newLogIds));
            
            foreach (WebhookLog::find($newLogIds) as $log) {
                $this->line("  Event: {$log->event} - Status: {$log->status}");
            }
        }

        if ($newLogs > 0) {
            $this->info("\n✅ SUCCESS! Webhook was dispatched!");
        } else {
            $this->error("\n❌ FAILED! Webhook was NOT dispatched!");
        }

        return 0;
    }
}

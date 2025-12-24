<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\WebhookLog;

class WebhookStats extends Command
{
    protected $signature = 'webhook:stats';
    protected $description = 'Show webhook statistics';

    public function handle()
    {
        $total = WebhookLog::count();
        $today = WebhookLog::whereDate('created_at', now())->count();
        $estimate = WebhookLog::where('event', 'estimate.created')->count();
        $invoice = WebhookLog::where('event', 'invoice.created')->count();
        $delivered = WebhookLog::where('status', 'delivered')->count();
        $failed = WebhookLog::where('status', 'failed')->count();

        $this->line("═══════════════════════════════════════");
        $this->line("         📊 WEBHOOK STATISTICS          ");
        $this->line("═══════════════════════════════════════");
        $this->line("Total webhooks in DB:  $total");
        $this->line("Today:                 $today");
        $this->line("───────────────────────────────────────");
        $this->line("Estimate webhooks:     $estimate");
        $this->line("Invoice webhooks:      $invoice");
        $this->line("───────────────────────────────────────");
        $this->line("Delivered:             $delivered ✅");
        $this->line("Failed:                $failed ❌");
        $this->line("═══════════════════════════════════════");
        
        if ($delivered > 0) {
            $this->info("✅ Webhooks are working!");
        }
    }
}

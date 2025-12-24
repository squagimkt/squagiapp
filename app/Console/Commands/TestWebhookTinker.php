<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Estimate;
use App\Models\WebhookLog;

class TestWebhookTinker extends Command
{
    protected $signature = 'webhook:tinker';
    protected $description = 'Test webhook from tinker-like command';

    public function handle()
    {
        $before = WebhookLog::count();
        $this->line("WebhookLogs before: $before");

        $estimate = Estimate::create([
            'company_id' => 1,
            'user_company_id' => 1,
            'status' => 'pending',
            'hash' => bin2hex(random_bytes(12)),
            'subtotal' => 200,
            'total_tax' => 20,
            'total' => 220,
            'date' => now(),
            'duedate' => now()->addDays(7),
        ]);

        $this->line("✅ Estimate created: ID {$estimate->id}");

        sleep(1);

        $after = WebhookLog::count();
        $newLogs = $after - $before;

        $this->line("\nWebhookLogs after: $after");
        $this->line("New logs: $newLogs");

        if ($newLogs > 0) {
            $this->info("✅ SUCCESS! Webhook dispatched");
        } else {
            $this->error("❌ FAILED! No webhook");
        }
    }
}

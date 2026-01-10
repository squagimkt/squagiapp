<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Invoice;
use Carbon\Carbon;

class DebugSubscriptions extends Command
{
    protected $signature = 'debug:subscriptions';
    protected $description = 'Debug subscription queries';

    public function handle()
    {
        $user = auth()->check() ? auth()->user() : null;
        $companyId = $user ? $user->company_id : 1; // Default to company 1 (Leo)
        
        $this->info("=== DEBUG SUBSCRIPTIONS ===");
        $this->info("Company ID: " . ($companyId ?? 'null (all companies)'));
        $this->newLine();

        // Test 1
        $count1 = Invoice::where('type', 'Assinatura')->count();
        $this->info("1. All subscriptions (no filter): {$count1}");

        // Test 2
        $count2 = Invoice::where('company_id', $companyId)->where('type', 'Assinatura')->count();
        $this->info("2. Subscriptions for company {$companyId}: {$count2}");

        // Test 3
        $count3 = Invoice::where('company_id', $companyId)
            ->where('type', 'Assinatura')
            ->where('status', '!=', 'canceled')
            ->count();
        $this->info("3. Non-canceled subscriptions: {$count3}");

        // Test 4
        $startDate = now()->subMonths(12)->startOfMonth();
        $endDate = now()->endOfMonth();
        $count4 = Invoice::where('company_id', $companyId)
            ->where('type', 'Assinatura')
            ->where('status', '!=', 'canceled')
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->count();
        $this->info("4. Period {$startDate->format('Y-m-d')} to {$endDate->format('Y-m-d')}: {$count4}");

        // Test 5: ONLY MASTERS
        $count5 = Invoice::where('company_id', $companyId)
            ->where('type', 'Assinatura')
            ->where('status', '!=', 'canceled')
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->whereNull('parent_invoice_id')
            ->count();
        $this->info("5. MASTERS ONLY (no parent): {$count5}");

        // List them
        $this->newLine();
        $this->info("MASTERS (no parent) found:");
        $subs = Invoice::where('company_id', $companyId)
            ->where('type', 'Assinatura')
            ->where('status', '!=', 'canceled')
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->whereNull('parent_invoice_id')
            ->get(['id', 'type', 'status', 'date', 'total', 'company_id']);
        
        foreach ($subs as $sub) {
            $this->line("  ID: {$sub->id}, Status: {$sub->status}, Date: {$sub->date}, Total: {$sub->total}");
        }

        // Check if type is really 'subscription'
        $this->newLine();
        $this->info("Types in database for company {$companyId}:");
        $types = Invoice::where('company_id', $companyId)
            ->distinct()
            ->pluck('type');
        foreach ($types as $type) {
            $this->line("  - {$type}");
        }

        // Check statuses
        $this->newLine();
        $this->info("Statuses in database for company {$companyId}:");
        $statuses = Invoice::where('company_id', $companyId)
            ->distinct()
            ->pluck('status');
        foreach ($statuses as $status) {
            $this->line("  - {$status}");
        }
    }
}

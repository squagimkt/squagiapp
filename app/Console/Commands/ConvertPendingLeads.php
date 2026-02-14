<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Lead;
use App\Models\Invoice;
use App\Services\ConvertLeadToCustomerService;
use Illuminate\Support\Facades\Log;

class ConvertPendingLeads extends Command
{
    protected $signature = 'convert:pending-leads';
    protected $description = 'Convert all leads that have paid invoices but are not yet converted (automatic retry)';

    public function handle()
    {
        $this->line("=== CONVERTING PENDING LEADS WITH PAID INVOICES ===\n");

        // Find all leads that have:
        // 1. At least one paid invoice
        // 2. Not yet converted or without company_id
        // 3. Have email and first_name (required for conversion)
        $leadsToConvert = Lead::whereHas('invoices', function ($subquery) {
            $subquery->where('status', 'paid');
        })
            ->where(function ($query) {
                $query->where('converted', false)
                    ->orWhereNull('company_id');
            })
            ->whereNotNull('email')
            ->where('first_name', '!=', '')
            ->with('invoices')
            ->get();

        if ($leadsToConvert->isEmpty()) {
            $this->info("✅ No pending leads to convert");
            return 0;
        }

        $this->line("Found " . $leadsToConvert->count() . " leads to convert\n");

        $service = new ConvertLeadToCustomerService();
        $successCount = 0;
        $failureCount = 0;

        foreach ($leadsToConvert as $lead) {
            $this->line("Converting Lead #" . $lead->id . " - " . $lead->first_name . " " . $lead->last_name . ":");

            // Check if can be converted
            $canConvert = $service->canConvert($lead);
            if (!$canConvert['can_convert']) {
                $this->warn("  ❌ Cannot convert: " . $canConvert['reason']);
                $failureCount++;
                continue;
            }

            try {
                $result = $service->convert($lead);
                if ($result) {
                    $this->info("  ✅ Converted successfully! Company ID: " . $lead->company_id);
                    $successCount++;
                } else {
                    $this->warn("  ❌ Conversion returned false");
                    $failureCount++;
                }
            } catch (\Exception $e) {
                $this->error("  ❌ Error: " . $e->getMessage());
                Log::error("Error converting lead {$lead->id}: " . $e->getMessage());
                $failureCount++;
            }
        }

        $this->line("\n=== SUMMARY ===");
        $this->line("✅ Successful: " . $successCount);
        $this->line("❌ Failed: " . $failureCount);

        return 0;
    }
}
?>

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Lead;
use App\Services\ConvertLeadToCustomerService;

class ConvertLead extends Command
{
    protected $signature = 'convert:lead {id}';
    protected $description = 'Convert a lead to customer manually';

    public function handle()
    {
        $id = $this->argument('id');
        $lead = Lead::find($id);

        if (!$lead) {
            $this->error("Lead ID $id NOT FOUND");
            return 1;
        }

        $this->line("=== CONVERTING LEAD ID $id TO CUSTOMER ===");
        $this->line("Name: " . $lead->first_name . " " . $lead->last_name);
        $this->line("Email: " . $lead->email);
        $this->line("Company ID: " . ($lead->company_id ?? 'NULL'));
        $this->line("Converted: " . ($lead->converted ? 'YES' : 'NO'));

        $service = new ConvertLeadToCustomerService();

        $result = $service->convert($lead);

        if ($result) {
            $this->info("✅ Lead $id converted successfully!");
            $lead->refresh();
            $this->line("New Company ID: " . $lead->company_id);
            $this->line("Converted: " . ($lead->converted ? 'YES' : 'NO'));
            return 0;
        } else {
            $this->error("❌ Failed to convert lead $id");
            return 1;
        }
    }
}
?>

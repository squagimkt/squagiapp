<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Lead;
use App\Models\LeadStage;

class FixLeadStage extends Command
{
    protected $signature = 'fix:lead-stage {id}';
    protected $description = 'Fix lead stage to Cliente if converted but stage is wrong';

    public function handle()
    {
        $id = $this->argument('id');
        $lead = Lead::with('stage')->find($id);

        if (!$lead) {
            $this->error("Lead ID $id NOT FOUND");
            return 1;
        }

        $this->line("=== FIXING LEAD STAGE ===");
        $this->line("Lead ID: " . $lead->id);
        $this->line("Name: " . $lead->first_name . " " . $lead->last_name);
        $this->line("Converted: " . ($lead->converted ? 'YES' : 'NO'));
        $this->line("Current Stage: " . $lead->stage?->name);

        if (!$lead->converted) {
            $this->warn("Lead is not converted, skipping...");
            return 1;
        }

        $clienteStage = LeadStage::where('name', 'Cliente')->first();
        if (!$clienteStage) {
            $this->error("Stage 'Cliente' not found in database");
            return 1;
        }

        if ($lead->stage_id === $clienteStage->id) {
            $this->info("✅ Lead stage is already correct (Cliente)");
            return 0;
        }

        $this->line("\nUpdating stage to 'Cliente' (ID: " . $clienteStage->id . ")...");
        $lead->update(['stage_id' => $clienteStage->id]);

        $lead->refresh();
        $this->info("✅ Lead stage updated successfully!");
        $this->line("New Stage: " . $lead->stage->name);

        return 0;
    }
}
?>

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Estimate;

class CheckEstimateByHash extends Command
{
    protected $signature = 'check:estimate-by-hash {hash}';
    protected $description = 'Check estimate by hash';

    public function handle()
    {
        $hash = $this->argument('hash');
        $estimate = Estimate::where('hash', $hash)->with(['company', 'lead'])->first();

        if (!$estimate) {
            $this->error("Orçamento não encontrado!");
            return;
        }

        $this->info("\n=== DADOS DO ORÇAMENTO ===\n");
        $this->line("ID: {$estimate->id}");
        $this->line("Hash: {$estimate->hash}");
        $this->line("Status: {$estimate->status}");
        $this->line("company_id: " . ($estimate->company_id ? $estimate->company_id : 'NULL'));
        $this->line("lead_id: " . ($estimate->lead_id ? $estimate->lead_id : 'NULL'));
        $this->line("invoice_id: " . ($estimate->invoice_id ? $estimate->invoice_id : 'NULL'));
        
        if ($estimate->company_id) {
            $company = $estimate->company;
            $this->line("→ Empresa: " . ($company ? $company->name : 'NOT LOADED'));
        }
        if ($estimate->lead_id) {
            $lead = $estimate->lead;
            $this->line("→ Lead: " . ($lead ? "{$lead->first_name} {$lead->last_name}" : 'NOT LOADED'));
        }
        $this->line("");
    }
}

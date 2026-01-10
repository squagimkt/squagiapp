<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Estimate;

class CheckEstimates extends Command
{
    protected $signature = 'check:estimates';
    protected $description = 'Check last 5 estimates';

    public function handle()
    {
        $estimates = Estimate::orderBy('id', 'desc')->limit(5)->get();

        $this->info("\n=== ÚLTIMOS 5 ORÇAMENTOS ===\n");

        foreach ($estimates as $est) {
            $this->line("ID: {$est->id}");
            $this->line("  Status: {$est->status}");
            $this->line("  company_id: " . ($est->company_id ? $est->company_id : 'NULL'));
            $this->line("  lead_id: " . ($est->lead_id ? $est->lead_id : 'NULL'));
            $this->line("  invoice_id: " . ($est->invoice_id ? $est->invoice_id : 'NULL'));
            
            if ($est->company_id) {
                $company = $est->company;
                $this->line("  → Empresa: " . ($company ? $company->name : 'NOT LOADED'));
            }
            if ($est->lead_id) {
                $lead = $est->lead;
                $this->line("  → Lead: " . ($lead ? "{$lead->first_name} {$lead->last_name}" : 'NOT LOADED'));
            }
            $this->line("");
        }
    }
}

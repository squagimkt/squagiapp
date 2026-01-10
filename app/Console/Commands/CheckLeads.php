<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Lead;

class CheckLeads extends Command
{
    protected $signature = 'check:leads';
    protected $description = 'Check leads available';

    public function handle()
    {
        $leads = Lead::orderBy('created_at', 'desc')->limit(10)->get();

        $this->info("\n=== LEADS ENCONTRADOS ===\n");
        $this->line("Total: " . Lead::count());
        $this->line("");

        foreach ($leads as $lead) {
            $this->line("ID: {$lead->id}");
            $this->line("  Nome: {$lead->first_name} {$lead->last_name}");
            $this->line("  Email: {$lead->email}");
            $this->line("  Company ID: " . ($lead->company_id ? $lead->company_id : 'NULL'));
            $this->line("");
        }
    }
}

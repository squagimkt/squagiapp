<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Lead;

class CheckLead extends Command
{
    protected $signature = 'check:lead {id}';
    protected $description = 'Check lead status and invoices';

    public function handle()
    {
        $id = $this->argument('id');
        $lead = Lead::with(['company', 'invoices' => function ($q) {
            $q->with('payments');
        }])->find($id);

        if (!$lead) {
            $this->error("Lead ID $id NOT FOUND");
            return 1;
        }

        $this->line("=== LEAD ID $id ===");
        $this->line("Nome: " . $lead->first_name . " " . $lead->last_name);
        $this->line("Email: " . $lead->email);
        $this->line("Company ID: " . ($lead->company_id ?? 'NULL'));
        $this->line("Converted: " . ($lead->converted ? 'YES' : 'NO'));
        $this->line("Stage: " . $lead->stage?->name);

        $this->line("\n=== INVOICES ===");
        $invoices = $lead->invoices;
        $this->line("Total: " . $invoices->count());

        foreach ($invoices as $inv) {
            $paidAmount = $inv->payments()->sum('value');
            $this->line("\nInvoice #" . $inv->id . ":");
            $this->line("  Status: " . $inv->status);
            $this->line("  Total: R$ " . number_format($inv->value, 2, ',', '.'));
            $this->line("  Paid: R$ " . number_format($paidAmount, 2, ',', '.'));
            $this->line("  Balance: R$ " . number_format($inv->value - $paidAmount, 2, ',', '.'));
            $this->line("  Payments: " . $inv->payments()->count());
            foreach ($inv->payments as $pay) {
                $this->line("    - Payment #" . $pay->id . ": R$ " . number_format($pay->value, 2, ',', '.') . " on " . $pay->date);
            }
        }

        return 0;
    }
}
?>

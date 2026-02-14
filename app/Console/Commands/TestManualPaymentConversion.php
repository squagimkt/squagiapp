<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Lead;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Services\InvoiceService;

class TestManualPaymentConversion extends Command
{
    protected $signature = 'test:manual-payment-conversion';
    protected $description = 'Test automatic lead conversion when adding manual payment to invoice';

    public function handle()
    {
        $this->line("=== TEST: MANUAL PAYMENT CONVERSION ===\n");

        // Create test lead
        $this->line("1️⃣ Creating test lead...");
        $lead = Lead::create([
            'first_name' => 'Test',
            'last_name' => 'Lead',
            'email' => 'test-manual-' . time() . '@exemplo.com',
            'phone' => null,
            'stage_id' => 1,
        ]);
        $this->info("   ✅ Created Lead #" . $lead->id);

        // Create test invoice
        $this->line("\n2️⃣ Creating test invoice...");
        $invoice = Invoice::create([
            'lead_id' => $lead->id,
            'company_id' => null,
            'hash' => 'TST' . uniqid(),
            'value' => 500.00,
            'status' => 'pending',
            'duedate' => now()->addDays(15),
        ]);
        $this->info("   ✅ Created Invoice #" . $invoice->id . " - R$ 500,00");

        // Add manual payment
        $this->line("\n3️⃣ Adding manual payment of R$ 500,00...");
        $payment = InvoicePayment::create([
            'invoice_id' => $invoice->id,
            'value' => 500.00,
            'paymentmethod' => 'manual',
            'date' => now(),
            'daterecorded' => now(),
            'transactionid' => 'TEST-' . uniqid(),
        ]);
        $this->info("   ✅ Created Payment #" . $payment->id);

        // Wait a moment for async events
        sleep(2);

        // Check lead status
        $this->line("\n4️⃣ Checking lead conversion status...");
        $lead->refresh();
        $invoice->refresh();

        $this->line("   Lead Status:");
        $this->line("     - ID: " . $lead->id);
        $this->line("     - Company ID: " . ($lead->company_id ?? 'NULL'));
        $this->line("     - Converted: " . ($lead->converted ? 'YES ✅' : 'NO ❌'));
        $this->line("     - Stage: " . $lead->stage?->name);

        $this->line("\n   Invoice Status:");
        $this->line("     - ID: " . $invoice->id);
        $this->line("     - Status: " . $invoice->status);
        $this->line("     - Total: R$ " . number_format($invoice->value, 2, ',', '.'));
        $this->line("     - Paid: R$ " . number_format($invoice->payments()->sum('value'), 2, ',', '.'));

        if ($lead->converted && $lead->company_id && $invoice->status === 'paid') {
            $this->info("\n✅ TEST PASSED: Lead was automatically converted on manual payment!");
            return 0;
        } else {
            $this->error("\n❌ TEST FAILED: Lead was not converted");
            if (!$lead->converted) {
                $this->line("   - Lead not marked as converted");
            }
            if (!$lead->company_id) {
                $this->line("   - Company not created");
            }
            if ($invoice->status !== 'paid') {
                $this->line("   - Invoice status not updated to 'paid'");
            }
            return 1;
        }
    }
}
?>

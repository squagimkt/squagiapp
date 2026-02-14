<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Lead;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Estimate;
use App\Models\Reminder;

class TestLeadConversionFullFlow extends Command
{
    protected $signature = 'test:lead-conversion-full-flow';
    protected $description = 'Test complete lead conversion flow: reminders deleted, estimates canceled, invoices canceled';

    public function handle()
    {
        $this->line("=== TEST: COMPLETE LEAD CONVERSION FLOW ===\n");

        // 1️⃣ Create test lead
        $this->line("1️⃣ Creating test lead...");
        $lead = Lead::create([
            'first_name' => 'Test',
            'last_name' => 'CompleteFlow',
            'email' => 'test-flow-' . time() . '@exemplo.com',
            'phone' => null,
            'stage_id' => 1,
        ]);
        $this->info("   ✅ Created Lead #" . $lead->id);

        // 2️⃣ Create pending reminders
        $this->line("\n2️⃣ Creating reminders...");
        $reminderPending = Reminder::create([
            'lead_id' => $lead->id,
            'user_id' => 1,
            'description' => 'Lembrete Pendente 1',
            'reminder_datetime' => now()->addDays(5),
            'sent' => false,
        ]);
        $this->info("   ✅ Created Reminder #" . $reminderPending->id . " (pending)");

        $reminderSent = Reminder::create([
            'lead_id' => $lead->id,
            'user_id' => 1,
            'description' => 'Lembrete Enviado',
            'reminder_datetime' => now()->subDays(5),
            'sent' => true,
        ]);
        $this->info("   ✅ Created Reminder #" . $reminderSent->id . " (sent)");

        // 3️⃣ Create pending estimates
        $this->line("\n3️⃣ Creating pending estimates...");
        $estimatePending = Estimate::create([
            'lead_id' => $lead->id,
            'company_id' => null,
            'hash' => 'EST' . uniqid(),
            'status' => 'pending',
            'value' => 1000.00,
            'duedate' => now()->addDays(30),
        ]);
        $this->info("   ✅ Created Estimate #" . $estimatePending->id . " (status: pending)");

        $estimateDraft = Estimate::create([
            'lead_id' => $lead->id,
            'company_id' => null,
            'hash' => 'DRF' . uniqid(),
            'status' => 'draft',
            'value' => 500.00,
            'duedate' => now()->addDays(20),
        ]);
        $this->info("   ✅ Created Estimate #" . $estimateDraft->id . " (status: draft)");

        // 4️⃣ Create various invoices
        $this->line("\n4️⃣ Creating invoices with different statuses...");
        
        // Invoice pending (should be canceled)
        $invoicePending = Invoice::create([
            'lead_id' => $lead->id,
            'company_id' => null,
            'hash' => 'INV-PEND-' . uniqid(),
            'value' => 2000.00,
            'status' => 'pending',
            'duedate' => now()->addDays(15),
        ]);
        $this->info("   ✅ Created Invoice #" . $invoicePending->id . " (status: pending)");

        // Invoice partial (should be canceled)
        $invoicePartial = Invoice::create([
            'lead_id' => $lead->id,
            'company_id' => null,
            'hash' => 'INV-PART-' . uniqid(),
            'value' => 1500.00,
            'status' => 'partial',
            'duedate' => now()->addDays(15),
        ]);
        $this->info("   ✅ Created Invoice #" . $invoicePartial->id . " (status: partial)");

        // Invoice that will trigger conversion (paid)
        $invoiceToConvert = Invoice::create([
            'lead_id' => $lead->id,
            'company_id' => null,
            'hash' => 'INV-PAID-' . uniqid(),
            'value' => 500.00,
            'status' => 'pending',
            'duedate' => now()->addDays(10),
        ]);
        $this->info("   ✅ Created Invoice #" . $invoiceToConvert->id . " (status: pending - will be paid)");

        // 5️⃣ Check statuses BEFORE conversion
        $this->line("\n5️⃣ Checking statuses BEFORE conversion...");
        $this->line("   Reminders: " . $lead->reminders()->count() . " total");
        $this->line("     - Pending: " . $lead->reminders()->where('sent', false)->count());
        $this->line("     - Sent: " . $lead->reminders()->where('sent', true)->count());
        $this->line("   Estimates: " . $lead->estimates()->count() . " total");
        $this->line("     - Pending: " . $lead->estimates()->where('status', 'pending')->count());
        $this->line("     - Draft: " . $lead->estimates()->where('status', 'draft')->count());
        $this->line("   Invoices: " . $lead->invoices()->count() . " total");
        $this->line("     - Pending: " . $lead->invoices()->where('status', 'pending')->count());
        $this->line("     - Partial: " . $lead->invoices()->where('status', 'partial')->count());
        $this->line("     - Paid: " . $lead->invoices()->where('status', 'paid')->count());

        // 6️⃣ Pay the invoice to trigger conversion
        $this->line("\n6️⃣ Registering payment to trigger conversion...");
        $payment = InvoicePayment::create([
            'invoice_id' => $invoiceToConvert->id,
            'value' => 500.00,
            'paymentmethod' => 'manual',
            'date' => now(),
            'daterecorded' => now(),
            'transactionid' => 'FLOW-' . uniqid(),
        ]);
        $this->info("   ✅ Payment registered - Conversion triggered!");

        // Wait for async processing
        sleep(2);

        // 7️⃣ Check statuses AFTER conversion
        $this->line("\n7️⃣ Checking statuses AFTER conversion...");
        
        $lead->refresh();
        
        $remindersAfter = $lead->reminders()->count();
        $remindersPendingAfter = $lead->reminders()->where('sent', false)->count();
        $remindersSentAfter = $lead->reminders()->where('sent', true)->count();
        
        $estimatesAfter = $lead->estimates()->count();
        $estimatesPendingAfter = $lead->estimates()->where('status', 'pending')->count();
        $estimatesDraftAfter = $lead->estimates()->where('status', 'draft')->count();
        $estimatesCanceledAfter = $lead->estimates()->where('status', 'canceled')->count();
        
        $invoicesAfter = $lead->invoices()->count();
        $invoicesPendingAfter = $lead->invoices()->where('status', 'pending')->count();
        $invoicesPartialAfter = $lead->invoices()->where('status', 'partial')->count();
        $invoicesCanceledAfter = $lead->invoices()->where('status', 'canceled')->count();
        $invoicesPaidAfter = $lead->invoices()->where('status', 'paid')->count();
        
        $this->line("   Reminders: " . $remindersAfter . " total");
        $this->line("     - Pending: " . $remindersPendingAfter . " (should be 0)");
        $this->line("     - Sent: " . $remindersSentAfter . " (should be 1)");
        $this->line("   Estimates: " . $estimatesAfter . " total");
        $this->line("     - Pending: " . $estimatesPendingAfter . " (should be 0)");
        $this->line("     - Draft: " . $estimatesDraftAfter . " (should be 0)");
        $this->line("     - Canceled: " . $estimatesCanceledAfter . " (should be 2)");
        $this->line("   Invoices: " . $invoicesAfter . " total");
        $this->line("     - Pending: " . $invoicesPendingAfter . " (should be 0)");
        $this->line("     - Partial: " . $invoicesPartialAfter . " (should be 0)");
        $this->line("     - Canceled: " . $invoicesCanceledAfter . " (should be 2)");
        $this->line("     - Paid: " . $invoicesPaidAfter . " (should be 1)");

        // 8️⃣ Conversion Status
        $this->line("\n8️⃣ Lead Conversion Status:");
        $this->line("   - Converted: " . ($lead->converted ? 'YES ✅' : 'NO ❌'));
        $this->line("   - Company: " . ($lead->company_id ? "ID {$lead->company_id} ✅" : 'NO ❌'));
        $this->line("   - Stage: " . ($lead->stage->name ?? 'Unknown'));

        // 9️⃣ Verify results
        $this->line("\n" . str_repeat("=", 60));
        $allCorrect = true;
        $issues = [];

        if ($remindersPendingAfter !== 0) {
            $allCorrect = false;
            $issues[] = "❌ Pending reminders were NOT deleted (found: $remindersPendingAfter)";
        }
        if ($remindersSentAfter !== 1) {
            $allCorrect = false;
            $issues[] = "❌ Sent reminders were not preserved (found: $remindersSentAfter)";
        }
        if ($estimatesPendingAfter !== 0) {
            $allCorrect = false;
            $issues[] = "❌ Pending estimates were NOT canceled (found: $estimatesPendingAfter)";
        }
        if ($estimatesDraftAfter !== 0) {
            $allCorrect = false;
            $issues[] = "❌ Draft estimates were NOT canceled (found: $estimatesDraftAfter)";
        }
        if ($estimatesCanceledAfter !== 2) {
            $allCorrect = false;
            $issues[] = "❌ Canceled estimates count is wrong (found: $estimatesCanceledAfter, expected: 2)";
        }
        if ($invoicesPendingAfter !== 0) {
            $allCorrect = false;
            $issues[] = "❌ Pending invoices were NOT canceled (found: $invoicesPendingAfter)";
        }
        if ($invoicesPartialAfter !== 0) {
            $allCorrect = false;
            $issues[] = "❌ Partial invoices were NOT canceled (found: $invoicesPartialAfter)";
        }
        if ($invoicesCanceledAfter !== 2) {
            $allCorrect = false;
            $issues[] = "❌ Canceled invoices count is wrong (found: $invoicesCanceledAfter, expected: 2)";
        }
        if ($invoicesPaidAfter !== 1) {
            $allCorrect = false;
            $issues[] = "❌ Paid invoices count is wrong (found: $invoicesPaidAfter, expected: 1)";
        }
        if (!$lead->converted) {
            $allCorrect = false;
            $issues[] = "❌ Lead was not converted";
        }
        if (!$lead->company_id) {
            $allCorrect = false;
            $issues[] = "❌ Company was not created";
        }

        if ($allCorrect) {
            $this->info("✅ TEST PASSED: All criteria met!");
            $this->line("   ✅ Pending reminders deleted");
            $this->line("   ✅ Sent reminders preserved");
            $this->line("   ✅ Pending estimates canceled");
            $this->line("   ✅ Draft estimates canceled");
            $this->line("   ✅ Pending invoices canceled");
            $this->line("   ✅ Partial invoices canceled");
            $this->line("   ✅ Paid invoice preserved");
            $this->line("   ✅ Lead converted");
            $this->line("   ✅ Company created");
            return 0;
        } else {
            $this->error("❌ TEST FAILED:");
            foreach ($issues as $issue) {
                $this->line($issue);
            }
            return 1;
        }
    }
}
?>

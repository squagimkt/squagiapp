<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Lead;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Reminder;

class TestReminderDeletionOnConversion extends Command
{
    protected $signature = 'test:reminder-deletion-conversion';
    protected $description = 'Test that pending reminders are deleted when a lead is converted';

    public function handle()
    {
        $this->line("=== TEST: REMINDER DELETION ON LEAD CONVERSION ===\n");

        // 1️⃣ Create test lead
        $this->line("1️⃣ Creating test lead...");
        $lead = Lead::create([
            'first_name' => 'Test',
            'last_name' => 'Reminders',
            'email' => 'test-reminders-' . time() . '@exemplo.com',
            'phone' => null,
            'stage_id' => 1,
        ]);
        $this->info("   ✅ Created Lead #" . $lead->id);

        // 2️⃣ Create pending reminders
        $this->line("\n2️⃣ Creating pending reminders...");
        $reminder1 = Reminder::create([
            'lead_id' => $lead->id,
            'user_id' => 1,
            'description' => 'Lembrete Pendente 1',
            'reminder_datetime' => now()->addDays(5),
            'sent' => false,
        ]);
        $this->info("   ✅ Created Reminder #" . $reminder1->id . " (pending)");

        $reminder2 = Reminder::create([
            'lead_id' => $lead->id,
            'user_id' => 1,
            'description' => 'Lembrete Enviado',
            'reminder_datetime' => now()->subDays(5),
            'sent' => true,
        ]);
        $this->info("   ✅ Created Reminder #" . $reminder2->id . " (sent)");

        // Verify before conversion
        $this->line("\n3️⃣ Checking reminders BEFORE conversion...");
        $pendingCount = Reminder::where('lead_id', $lead->id)->where('sent', false)->count();
        $sentCount = Reminder::where('lead_id', $lead->id)->where('sent', true)->count();
        $this->line("   - Pending reminders: " . $pendingCount);
        $this->line("   - Sent reminders: " . $sentCount);

        // 3️⃣ Create test invoice
        $this->line("\n4️⃣ Creating test invoice for conversion...");
        $invoice = Invoice::create([
            'lead_id' => $lead->id,
            'company_id' => null,
            'hash' => 'REM' . uniqid(),
            'value' => 500.00,
            'status' => 'pending',
            'duedate' => now()->addDays(15),
        ]);
        $this->info("   ✅ Created Invoice #" . $invoice->id);

        // 4️⃣ Register payment to trigger conversion
        $this->line("\n5️⃣ Registering payment to trigger conversion...");
        $payment = InvoicePayment::create([
            'invoice_id' => $invoice->id,
            'value' => 500.00,
            'paymentmethod' => 'manual',
            'date' => now(),
            'daterecorded' => now(),
            'transactionid' => 'REM-' . uniqid(),
        ]);
        $this->info("   ✅ Payment registered - Lead conversion triggered!");

        // Wait for async processing
        sleep(2);

        // 5️⃣ Check reminders AFTER conversion
        $this->line("\n6️⃣ Checking reminders AFTER conversion...");
        $lead->refresh();
        
        $pendingCountAfter = Reminder::where('lead_id', $lead->id)->where('sent', false)->count();
        $sentCountAfter = Reminder::where('lead_id', $lead->id)->where('sent', true)->count();
        $this->line("   - Pending reminders: " . $pendingCountAfter . " (should be 0)");
        $this->line("   - Sent reminders: " . $sentCountAfter . " (should still be 1)");

        // 6️⃣ Verify results
        $this->line("\n7️⃣ Conversion Status:");
        $this->line("   - Lead converted: " . ($lead->converted ? 'YES ✅' : 'NO ❌'));
        $this->line("   - Company created: " . ($lead->company_id ? "ID {$lead->company_id} ✅" : 'NO ❌'));
        $this->line("   - Stage updated: " . ($lead->stage->name ?? 'Unknown'));

        // Final verdict
        $this->line("\n" . str_repeat("=", 50));
        if ($pendingCountAfter === 0 && $sentCountAfter === 1 && $lead->converted && $lead->company_id) {
            $this->info("✅ TEST PASSED: All criteria met!");
            $this->line("   ✅ Pending reminders were deleted");
            $this->line("   ✅ Sent reminders were kept");
            $this->line("   ✅ Lead was converted");
            $this->line("   ✅ Company was created");
            return 0;
        } else {
            $this->error("❌ TEST FAILED: Check the results above");
            if ($pendingCountAfter !== 0) {
                $this->line("   ❌ Pending reminders were NOT deleted!");
            }
            if ($sentCountAfter !== 1) {
                $this->line("   ❌ Sent reminders were not preserved!");
            }
            if (!$lead->converted) {
                $this->line("   ❌ Lead was not converted!");
            }
            if (!$lead->company_id) {
                $this->line("   ❌ Company was not created!");
            }
            return 1;
        }
    }
}
?>

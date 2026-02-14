<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Lead;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Company;
use App\Models\InvoicePayment;
use App\Enums\StatusEnum;

class TestLeadConversionWithRecurring extends Command
{
    protected $signature = 'test:lead-conversion-recurring';
    protected $description = 'Test lead conversion with recurring invoices (Assinatura/Parcelamento)';

    public function handle()
    {
        $this->info('=== TEST: LEAD CONVERSION WITH RECURRING INVOICES ===');
        $this->newLine();

        // 1. CREATE TEST LEAD
        $initialStage = \App\Models\LeadStage::first();
        if (!$initialStage) {
            $this->error('No lead stage found in database');
            return;
        }

        $lead = Lead::create([
            'first_name' => 'Test',
            'last_name' => 'Recurring',
            'email' => 'test-recurring-' . time() . '@example.com',
            'phone' => null,
            'company_name' => 'Test Company Recurring',
            'stage_id' => $initialStage->id,
        ]);

        $this->line("✓ Created Lead #{$lead->id}");

        // Get user company
        $company = Company::first();
        if (!$company) {
            $this->error('No company found in database');
            return;
        }

        // 2. CREATE PARENT INVOICE (Assinatura - infinite)
        $parentInvoice = Invoice::create([
            'type' => 'Assinatura',
            'company_id' => null,  // ← Still null, will be updated during conversion
            'lead_id' => $lead->id,
            'user_company_id' => $company->id,
            'hash' => bin2hex(random_bytes(16)),
            'date' => now()->toDateString(),
            'duedate' => now()->addDays(7)->toDateString(),
            'subtotal' => 500,
            'total_tax' => 0,
            'discount' => 0,
            'discount_type' => 'none',
            'total' => 500,
            'status' => StatusEnum::INVOICE_PENDING,
            'infinite_recurrence' => true,
            'recurrence_period' => 'mensal',
            'is_recurring' => true,
        ]);

        $this->line("✓ Created Parent Invoice (Assinatura) #{$parentInvoice->id}");

        // Create item for parent
        InvoiceItem::create([
            'invoice_id' => $parentInvoice->id,
            'name' => 'Subscription Test',
            'unit' => 1,
            'value' => 500,
            'item_order' => 1,
        ]);

        // 3. CREATE CHILD INVOICES (cycles 2, 3, 4)
        $childInvoices = [];
        for ($cycle = 2; $cycle <= 4; $cycle++) {
            $dueDate = now()->addMonths($cycle - 1)->toDateString();
            
            $child = Invoice::create([
                'type' => 'Assinatura',
                'company_id' => null,  // ← Still null
                'lead_id' => $lead->id,
                'user_company_id' => $company->id,
                'parent_invoice_id' => $parentInvoice->id,
                'cycle_number' => $cycle,
                'hash' => bin2hex(random_bytes(16)),
                'date' => $dueDate,
                'duedate' => $dueDate,
                'subtotal' => 500,
                'total_tax' => 0,
                'discount' => 0,
                'discount_type' => 'none',
                'total' => 500,
                'status' => StatusEnum::INVOICE_PENDING,
                'is_recurring' => false,
            ]);

            // Create item for child
            InvoiceItem::create([
                'invoice_id' => $child->id,
                'name' => 'Subscription Test - Cycle ' . $cycle,
                'unit' => 1,
                'value' => 500,
                'item_order' => 1,
            ]);

            $childInvoices[] = $child;
        }

        $this->line("✓ Created " . count($childInvoices) . " Child Invoices (cycles 2, 3, 4)");

        // BEFORE CONVERSION
        $this->newLine();
        $this->line('<fg=yellow>BEFORE CONVERSION:</fg>');
        $this->line('  Parent Invoice #' . $parentInvoice->id . ': status=' . $parentInvoice->status . ', parent_invoice_id=' . ($parentInvoice->parent_invoice_id ?? 'NULL') . ', company_id=' . ($parentInvoice->company_id ?? 'NULL'));
        
        foreach ($childInvoices as $child) {
            $this->line('  Child Invoice #' . $child->id . ': status=' . $child->status . ', parent_invoice_id=' . $child->parent_invoice_id . ', company_id=' . ($child->company_id ?? 'NULL'));
        }

        // 4. REGISTER PAYMENT ON PARENT INVOICE
        InvoicePayment::create([
            'invoice_id' => $parentInvoice->id,
            'value' => 500,
            'payment_type' => 'manual',
            'reference' => 'Manual Payment Test',
        ]);

        $parentInvoice->update(['status' => StatusEnum::INVOICE_PAID]);
        $this->line("✓ Registered payment on parent invoice");

        // 5. CONVERT LEAD
        $this->newLine();
        $this->line('<fg=cyan>CONVERTING LEAD...</fg>');
        
        sleep(2); // Wait for event processing

        $lead->refresh();

        if ($lead->converted && $lead->company_id) {
            $this->line('<fg=green>✓ Lead converted successfully</fg>');
            $this->line('  Lead.converted = ' . ($lead->converted ? 'true' : 'false'));
            $this->line('  Lead.company_id = ' . $lead->company_id);
            $this->line('  Lead.stage = ' . ($lead->stage ? $lead->stage->name : 'N/A'));
        } else {
            $this->line('<fg=red>✗ Lead conversion failed</fg>');
            return;
        }

        // 6. VERIFY AFTER CONVERSION
        $this->newLine();
        $this->line('<fg=yellow>AFTER CONVERSION:</fg>');

        $parentInvoice->refresh();
        $this->line('  Parent Invoice #' . $parentInvoice->id . ': status=' . $parentInvoice->status . ', company_id=' . ($parentInvoice->company_id ?? 'NULL'));

        foreach ($childInvoices as $child) {
            $child->refresh();
            $this->line('  Child Invoice #' . $child->id . ': status=' . $child->status . ', company_id=' . ($child->company_id ?? 'NULL'));
        }

        // 7. VALIDATE RESULTS
        $this->newLine();
        $this->line('<fg=cyan>VALIDATION RESULTS:</fg>');

        $results = [];

        // Parent should be PAID (it triggered the conversion)
        $results['parent_paid'] = $parentInvoice->status === StatusEnum::INVOICE_PAID;
        $this->line(($results['parent_paid'] ? '✓' : '✗') . ' Parent invoice is PAID: ' . $parentInvoice->status);

        // Parent should have company_id
        $results['parent_company'] = $parentInvoice->company_id === $lead->company_id;
        $this->line(($results['parent_company'] ? '✓' : '✗') . ' Parent has company_id: ' . ($parentInvoice->company_id ?? 'NULL'));

        // Children should be PENDING (NOT canceled)
        $childrenPending = true;
        foreach ($childInvoices as $child) {
            $child->refresh();
            $isPending = $child->status === StatusEnum::INVOICE_PENDING;
            $childrenPending = $childrenPending && $isPending;
            $this->line(($isPending ? '✓' : '✗') . ' Child #' . $child->id . ' is PENDING: ' . $child->status);
        }
        $results['children_pending'] = $childrenPending;

        // Children should have company_id
        $childrenCompany = true;
        foreach ($childInvoices as $child) {
            $child->refresh();
            $hasCompany = $child->company_id === $lead->company_id;
            $childrenCompany = $childrenCompany && $hasCompany;
            $this->line(($hasCompany ? '✓' : '✗') . ' Child #' . $child->id . ' has company_id: ' . ($child->company_id ?? 'NULL'));
        }
        $results['children_company'] = $childrenCompany;

        // Final summary
        $this->newLine();
        if ($results['parent_paid'] && $results['parent_company'] && $results['children_pending'] && $results['children_company']) {
            $this->info('✅ TEST PASSED: All validations passed!');
            $this->line('  ✓ Parent invoice remains PAID');
            $this->line('  ✓ Parent invoice has company_id');
            $this->line('  ✓ Child invoices remain PENDING (NOT canceled)');
            $this->line('  ✓ Child invoices have company_id inherited from parent');
            return;
        } else {
            $this->error('❌ TEST FAILED: Some validations failed!');
            $failed = [];
            foreach ($results as $key => $value) {
                if (!$value) {
                    $failed[] = $key;
                }
            }
            $this->line('Failed assertions: ' . implode(', ', $failed));
            return;
        }
    }
}

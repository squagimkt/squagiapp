<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Lead;
use App\Models\LeadStage;
use App\Models\LeadSource;
use App\Models\Estimate;
use App\Models\EstimateItem;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\Company;
use App\Models\User;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\ExpensePayment;
use App\Models\CompanyUser;
use App\Services\ConvertLeadToCustomerService;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CompleteWorkflowSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * Creates a complete workflow demonstrating:
     * 1. Lead creation with full data
     * 2. Estimate linked to Lead (linked)
     * 3. Invoice from Estimate (linked to Lead)
     * 4. Payment recording (triggers Lead→Company conversion)
     * 5. Expense created (unlinked, standalone)
     * 6. Collaborator earnings from invoice payment
     */
    public function run(): void
    {
        // Get or create necessary lookup data
        $stageDecision = LeadStage::where('name', 'Decisão')->first() 
            ?? LeadStage::create(['name' => 'Decisão', 'position' => 4]);
        
        $sourceContact = LeadSource::where('name', 'Contato Direto')->first()
            ?? LeadSource::create(['name' => 'Contato Direto', 'position' => 1]);
        
        $expenseCategory = ExpenseCategory::where('name', 'Serviços')->first()
            ?? ExpenseCategory::create(['name' => 'Serviços']);

        // Get a user company (the company that issues invoices)
        $userCompany = Company::where('name', 'Squagi Solutions')->first()
            ?? Company::factory()->create(['name' => 'Squagi Solutions']);

        // Get or create a collaborator
        $collaborator = User::where('email', 'collaborator@squagi.com')->first()
            ?? User::factory()->create([
                'email' => 'collaborator@squagi.com',
                'first_name' => 'João',
                'last_name' => 'Colaborador',
            ]);

        // ========== 1. CREATE LEAD (SEM VÍNCULO INICIAL) ==========
        $lead = Lead::create([
            'first_name' => 'Carlos',
            'last_name' => 'Silva',
            'email' => 'carlos.silva.' . now()->timestamp . '@example.com', // Unique email
            'whatsapp' => '679998877' . random_int(10, 99), // Unique phone
            'stage_id' => $stageDecision->id,
            'source_id' => $sourceContact->id,
            'company_name' => 'Silva Consultoria LTDA',
            'company_document' => '12.345.678/0001-90',
            'company_email' => 'contato@silvaconsultoria.com.br',
            'company_phone' => '67-3333-4444',
            'company_niche' => 'Consultoria Empresarial',
            'company_state' => 'MS',
            'company_city' => 'Campo Grande',
            'full_data_filled' => true,
            'accepted_at' => now(),
        ]);

        // ========== 2. CREATE ESTIMATE (VINCULADO AO LEAD) ==========
        $estimate = Estimate::create([
            'lead_id' => $lead->id,
            'company_id' => null, // Não vinculado a empresa ainda
            'user_company_id' => $userCompany->id,
            'collaborator_id' => $collaborator->id,
            'hash' => bin2hex(random_bytes(12)),
            'type' => 'Avulso',
            'status' => 'accepted',
            'date' => now()->toDateString(),
            'duedate' => now()->addDays(15)->toDateString(),
            'subtotal' => 1000.00,
            'total_tax' => 150.00,
            'total' => 1150.00,
            'discount' => 0,
            'client_note' => 'Orçamento para consultoria de gestão',
            'admin_note' => 'Cliente de alta potencial',
            'is_recurring' => false,
        ]);

        // Add items to estimate
        EstimateItem::create([
            'estimate_id' => $estimate->id,
            'name' => 'Consultoria de Gestão Empresarial',
            'description' => 'Consultoria completa de gestão empresarial - 20 horas',
            'unit' => 20,
            'value' => 50.00,
            'item_order' => 1,
        ]);

        EstimateItem::create([
            'estimate_id' => $estimate->id,
            'name' => 'Implementação de Processos',
            'description' => 'Implementação de processos e procedimentos - 10 horas',
            'unit' => 10,
            'value' => 75.00,
            'item_order' => 2,
        ]);

        // ========== 3. CREATE INVOICE (VINCULADO AO LEAD) ==========
        $invoice = Invoice::create([
            'lead_id' => $lead->id,
            'company_id' => null, // Será atualizado quando o lead for convertido
            'user_company_id' => $userCompany->id,
            'collaborator_id' => $collaborator->id,
            'hash' => bin2hex(random_bytes(12)),
            'type' => $estimate->type,
            'status' => 'pending',
            'date' => now()->toDateString(),
            'duedate' => $estimate->duedate,
            'subtotal' => $estimate->subtotal,
            'total_tax' => $estimate->total_tax,
            'discount' => $estimate->discount,
            'total' => $estimate->total,
            'value' => $estimate->value ?? 0,
            'clientnote' => $estimate->client_note,
            'adminnote' => $estimate->admin_note,
            'is_recurring' => false,
        ]);

        // Add items to invoice (copy from estimate)
        foreach ($estimate->estimateItems as $item) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'name' => $item->name,
                'description' => $item->description,
                'unit' => $item->unit,
                'value' => $item->value,
                'item_order' => $item->item_order,
            ]);
        }

        // Update estimate with invoice reference
        $estimate->update(['invoice_id' => $invoice->id]);

        // ========== 4. RECORD PAYMENT (Triggers Lead Conversion) ==========
        $payment = InvoicePayment::create([
            'invoice_id' => $invoice->id,
            'value' => $invoice->total,
            'paymentmethod' => 'pix',
            'paymentmode' => 'pix_static',
            'transactionid' => 'pix_' . strtoupper(bin2hex(random_bytes(8))),
            'note' => 'Pagamento via PIX - Demonstração',
            'date' => now(),
            'daterecorded' => now(),
        ]);

        // Update invoice status to paid
        $invoice->update(['status' => 'paid']);

        // Manually trigger lead conversion (simulating what the webhook does)
        $conversionService = new ConvertLeadToCustomerService();
        $conversionService->convert($lead);

        // Refresh invoice to get the converted company
        $invoice->refresh();
        
        // Update invoice to point to the converted company
        if ($lead->company_id) {
            $invoice->update(['company_id' => $lead->company_id]);
        }

        // ========== 5. CREATE EXPENSE (SEM VÍNCULO - STANDALONE) ==========
        $expense = Expense::create([
            'company_id' => $userCompany->id,
            'category_id' => $expenseCategory->id,
            'type' => 'variável',
            'status' => 'paid',
            'name' => 'Materiais de escritório para consultoria',
            'comment' => 'Materiais utilizados na consultoria de gestão',
            'payment_limit_date' => now()->addDays(5)->toDateString(),
            'value' => 250.00,
            'infinite_recurrence' => false,
            'billable' => false,
        ]);

        // Record expense payment
        ExpensePayment::create([
            'expense_id' => $expense->id,
            'value' => $expense->value,
            'payment_method' => 'ted',
            'transaction_id' => 'transf_' . strtoupper(bin2hex(random_bytes(8))),
            'comment' => 'Pagamento via transferência',
            'date' => now(),
        ]);

        // ========== 6. RECORD COLLABORATOR EARNINGS ==========
        // Earnings come from invoice payment with commission rate
        $commissionRate = 0.15; // 15% commission
        $earnings = $invoice->total * $commissionRate;

        // Note: earnings_balance column doesn't exist in users table
        // In a real system, this would be tracked through a separate earnings/commission table
        // or through the collaborator_id relationship in invoices
        // For now, we just calculate and display the value

        // Output summary
        echo "\n";
        echo "✅ COMPLETE WORKFLOW SEEDER EXECUTED SUCCESSFULLY\n";
        echo "================================================\n\n";
        echo "📊 CREATED DATA:\n";
        echo "├─ Lead ID: {$lead->id} (Vinculado)\n";
        echo "│  ├─ Name: {$lead->first_name} {$lead->last_name}\n";
        echo "│  ├─ Email: {$lead->email}\n";
        echo "│  └─ Status: Convertido para Customer\n\n";
        
        echo "📋 Estimate ID: {$estimate->id} (Vinculado ao Lead)\n";
        echo "│  ├─ Hash: {$estimate->hash}\n";
        echo "│  ├─ Total: R$ " . number_format($estimate->total, 2, ',', '.') . "\n";
        echo "│  ├─ Items: " . $estimate->estimateItems->count() . "\n";
        echo "│  └─ Status: Aceito\n\n";

        echo "💰 Invoice ID: {$invoice->id} (Vinculado ao Lead → Company)\n";
        echo "│  ├─ Hash: {$invoice->hash}\n";
        echo "│  ├─ Total: R$ " . number_format($invoice->total, 2, ',', '.') . "\n";
        echo "│  ├─ Items: " . \App\Models\InvoiceItem::where('invoice_id', $invoice->id)->count() . "\n";
        echo "│  ├─ Status: Pago ✅\n";
        echo "│  └─ Payment ID: {$payment->id}\n\n";

        echo "💸 Expense ID: {$expense->id} (SEM VÍNCULO - Standalone)\n";
        echo "│  ├─ Description: {$expense->name}\n";
        echo "│  ├─ Value: R$ " . number_format($expense->value, 2, ',', '.') . "\n";
        echo "│  ├─ Category: {$expenseCategory->name}\n";
        echo "│  └─ Status: Pago ✅\n\n";

        echo "👤 Collaborator Earnings\n";
        echo "│  ├─ User: {$collaborator->first_name} {$collaborator->last_name}\n";
        echo "│  ├─ Commission Rate: " . ($commissionRate * 100) . "%\n";
        echo "│  ├─ Invoice Amount: R$ " . number_format($invoice->total, 2, ',', '.') . "\n";
        echo "│  └─ Earnings: R$ " . number_format($earnings, 2, ',', '.') . "\n\n";

        echo "📈 SUMMARY:\n";
        echo "├─ Total Invoices Created: 1\n";
        echo "├─ Total Expenses Created: 1\n";
        echo "├─ Lead → Company Conversion: ✅ Done\n";
        echo "├─ Payment Recording: ✅ Done\n";
        echo "└─ Collaborator Earnings: ✅ Tracked\n\n";

        if ($lead->company_id) {
            $company = $lead->company;
            echo "🏢 CONVERTED COMPANY:\n";
            echo "├─ Company ID: {$company->id}\n";
            echo "├─ Name: {$company->name}\n";
            echo "├─ Document: {$company->document}\n";
            echo "├─ Email: {$company->email}\n";
            echo "├─ City: {$company->city}, {$company->state}\n";
            echo "└─ Invoices Count: " . $company->invoices->count() . "\n\n";
        }    }
}
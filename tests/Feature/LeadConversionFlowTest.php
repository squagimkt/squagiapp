<?php

namespace Tests\Feature;

use App\Enums\StatusEnum;
use App\Models\User;
use App\Models\Company;
use App\Models\Lead;
use App\Models\Estimate;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\LeadStage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadConversionFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Company $company;
    protected LeadStage $stage;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed required data
        $this->seed([
            \Database\Seeders\LeadStagesSeeder::class,
            \Database\Seeders\LeadSourcesSeeder::class,
        ]);

        // Criar usuário admin
        $this->admin = User::factory()->create([
            'email' => 'admin@test.com',
            'role' => 'admin',
        ]);

        // Criar empresa padrão
        $this->company = Company::factory()->create([
            'name' => 'Empresa Teste',
        ]);

        // Usar estágio de leads existente
        $this->stage = LeadStage::first();

        $this->actingAs($this->admin);
    }

    public function test_complete_lead_to_invoice_conversion_flow()
    {
        // 1️⃣ CRIAR UM LEAD
        $lead = Lead::factory()->create([
            'first_name' => 'João',
            'last_name' => 'Silva',
            'email' => 'joao@example.com',
            'phone' => '31999999999',
            'stage_id' => $this->stage->id,
            'company_name' => 'Empresa do João',
            'company_document' => '12345678901234',
        ]);

        expect($lead->id)->toBeGreaterThan(0);
        expect($lead->first_name)->toBe('João');

        // 2️⃣ CRIAR UM ORÇAMENTO PARA ESSE LEAD
        $estimate = Estimate::factory()->create([
            'lead_id' => $lead->id,
            'company_id' => $this->company->id,
            'status' => StatusEnum::ESTIMATE_PENDING,
            'total' => 1000.00,
            'date' => now(),
            'duedate' => now()->addDays(7),
        ]);

        expect($estimate->id)->toBeGreaterThan(0);
        expect($estimate->lead_id)->toBe($lead->id);
        expect($estimate->status)->toBe(StatusEnum::ESTIMATE_PENDING);

        // 3️⃣ ACEITAR O ORÇAMENTO
        $estimate->update(['status' => StatusEnum::ESTIMATE_ACCEPTED]);
        $estimate->refresh();

        expect($estimate->status)->toBe(StatusEnum::ESTIMATE_ACCEPTED);

        // 4️⃣ PREENCHER INFORMAÇÕES FALTANTES E CRIAR FATURA
        $invoice = Invoice::factory()->create([
            'lead_id' => $lead->id,
            'company_id' => $this->company->id,
            'status' => StatusEnum::INVOICE_PENDING,
            'total' => $estimate->total,
        ]);

        // Link the invoice to the estimate
        $estimate->update(['invoice_id' => $invoice->id]);

        expect($invoice->id)->toBeGreaterThan(0);
        expect($invoice->lead_id)->toBe($lead->id);

        // 5️⃣ VERIFICAR SE A FATURA FOI CRIADA
        $invoices = Invoice::where('lead_id', $lead->id)->get();
        expect($invoices->count())->toBe(1);
        expect($invoices->first()->id)->toBe($invoice->id);

        // 6️⃣ ADICIONAR UM PAGAMENTO À FATURA
        $payment = InvoicePayment::factory()->create([
            'invoice_id' => $invoice->id,
            'value' => $invoice->total,
            'date' => now(),
            'daterecorded' => now(),
        ]);

        expect($payment->id)->toBeGreaterThan(0);
        expect($payment->invoice_id)->toBe($invoice->id);
        expect($payment->value)->toBe($invoice->total);

        // Atualizar status da fatura para pago
        $invoice->update(['status' => StatusEnum::INVOICE_PAID]);
        $invoice->refresh();

        expect($invoice->status)->toBe(StatusEnum::INVOICE_PAID);

        // 7️⃣ CONVERTER LEAD PARA CLIENTE (marcar company_id)
        $clientCompany = Company::factory()->create([
            'name' => 'Empresa de ' . $lead->first_name . ' ' . $lead->last_name,
            'email' => $lead->email,
            'phone' => $lead->phone,
            'lead_id' => $lead->id,
        ]);

        $lead->update(['company_id' => $clientCompany->id]);
        $lead->refresh();

        expect($lead->company_id)->toBe($clientCompany->id);

        // 8️⃣ VERIFICAR SE FOI CRIADO CLIENTE E EMPRESA
        expect($clientCompany->id)->toBeGreaterThan(0);
        expect($clientCompany->lead_id)->toBe($lead->id);

        // Criar usuário cliente
        $clientUser = User::factory()->create([
            'email' => $lead->email,
            'first_name' => $lead->first_name,
            'last_name' => $lead->last_name,
            'phone' => $lead->phone,
            'role' => 'user',
        ]);

        expect($clientUser->id)->toBeGreaterThan(0);
        expect($clientUser->email)->toBe($lead->email);

        // Vincular usuário à empresa através de CompanyUser
        \App\Models\CompanyUser::create([
            'user_id' => $clientUser->id,
            'company_id' => $clientCompany->id,
            'role' => 'owner',
            'status' => true,
        ]);

        $companiesCount = $clientUser->companies()->count();
        expect($companiesCount)->toBeGreaterThan(0);

        // 9️⃣ VERIFICAR SE TUDO ESTÁ VINCULADO
        // Verificar relacionamento Lead -> Estimate
        $estimatesOfLead = $lead->estimates()->get();
        expect($estimatesOfLead->count())->toBe(1);
        expect($estimatesOfLead->first()->id)->toBe($estimate->id);

        // Verificar que a fatura existe com o lead
        $invoicesWithLead = Invoice::where('lead_id', $lead->id)->get();
        expect($invoicesWithLead->count())->toBe(1);

        // Verificar relacionamento Estimate -> Invoice
        expect($estimate->invoice_id)->toBe($invoice->id);

        // Verificar relacionamento Invoice -> Lead
        expect($invoice->lead_id)->toBe($lead->id);

        // Verificar relacionamento Invoice -> Payment
        $paymentsOfInvoice = $invoice->payments()->get();
        expect($paymentsOfInvoice->count())->toBe(1);
        expect($paymentsOfInvoice->first()->id)->toBe($payment->id);

        // Verificar relacionamento Lead -> Company (cliente)
        expect($clientCompany->lead_id)->toBe($lead->id);

        // Verificar conversão completa
        expect($lead->company_id)->toBe($clientCompany->id);
        expect($invoice->status)->toBe(StatusEnum::INVOICE_PAID);
        expect($estimate->status)->toBe(StatusEnum::ESTIMATE_ACCEPTED);
        expect($clientUser->role)->toBe('user');
    }

    public function test_lead_estimate_relationship()
    {
        $lead = Lead::factory()->create([
            'stage_id' => $this->stage->id,
        ]);

        $estimate = Estimate::factory()->create([
            'lead_id' => $lead->id,
            'company_id' => $this->company->id,
        ]);

        expect($lead->estimates->count())->toBe(1);
        expect($lead->estimates->first()->id)->toBe($estimate->id);
    }

    public function test_estimate_to_invoice_flow()
    {
        $lead = Lead::factory()->create([
            'stage_id' => $this->stage->id,
        ]);

        $estimate = Estimate::factory()->create([
            'lead_id' => $lead->id,
            'company_id' => $this->company->id,
            'total' => 1500.00,
        ]);

        $invoice = Invoice::factory()->create([
            'lead_id' => $lead->id,
            'company_id' => $this->company->id,
            'status' => StatusEnum::INVOICE_PENDING,
            'total' => $estimate->total,
        ]);

        // Link estimate to invoice
        $estimate->update(['invoice_id' => $invoice->id]);

        expect($estimate->invoice_id)->toBe($invoice->id);
        expect($invoice->lead_id)->toBe($lead->id);
        expect($invoice->total)->toBe($estimate->total);
    }

    public function test_invoice_payment_status()
    {
        $invoice = Invoice::factory()->create([
            'total' => 2000.00,
            'status' => StatusEnum::INVOICE_PENDING,
        ]);

        $payment = InvoicePayment::factory()->create([
            'invoice_id' => $invoice->id,
            'value' => $invoice->total,
        ]);

        $invoice->update(['status' => StatusEnum::INVOICE_PAID]);

        expect($invoice->status)->toBe(StatusEnum::INVOICE_PAID);
        expect($invoice->payments->count())->toBe(1);
    }

    public function test_lead_conversion_updates_status()
    {
        $lead = Lead::factory()->create([
            'stage_id' => $this->stage->id,
        ]);

        expect($lead->company_id)->toBeNull();

        $clientCompany = Company::factory()->create([
            'lead_id' => $lead->id,
        ]);

        $lead->update(['company_id' => $clientCompany->id]);
        $lead->refresh();

        expect($lead->company_id)->toBe($clientCompany->id);
    }

    public function test_client_company_linked_to_lead()
    {
        $lead = Lead::factory()->create([
            'stage_id' => $this->stage->id,
        ]);

        $clientCompany = Company::factory()->create([
            'lead_id' => $lead->id,
        ]);

        expect($clientCompany->lead_id)->toBe($lead->id);

        $company = Company::where('id', $clientCompany->id)->first();
        expect($company->lead_id)->toBe($lead->id);
    }
}

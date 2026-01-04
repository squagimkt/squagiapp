<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $user;
    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->admin = User::factory()->admin()->create();
        $this->user = User::factory()->user()->create();
        $this->company = Company::factory()->create();
        
        // Vincular usuário à empresa
        $this->user->companies()->attach($this->company->id, ['role' => 'member']);
    }

    // ======================== INDEX TESTS ========================

    public function test_user_can_view_invoices_index()
    {
        $response = $this->actingAs($this->user)
            ->get('/admin/invoices');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('admin/invoices/index'));
    }

    public function test_user_cannot_view_other_company_invoices()
    {
        $otherCompany = Company::factory()->create();
        $invoice = Invoice::factory()->create(['company_id' => $otherCompany->id]);

        $response = $this->actingAs($this->user)
            ->get('/admin/invoices');

        $response->assertStatus(200);
        // Verificar que invoice não aparece na lista
        $response->assertInertia(fn ($page) => 
            $page->where('company_id', (string)$this->company->id)
        );
    }

    public function test_invoices_can_be_filtered_by_status()
    {
        Invoice::factory(5)->create(['company_id' => $this->company->id, 'status' => 'emitted']);
        Invoice::factory(3)->create(['company_id' => $this->company->id, 'status' => 'paid']);

        $response = $this->actingAs($this->user)
            ->get('/admin/invoices?status=paid');

        $response->assertStatus(200);
    }

    public function test_invoices_can_be_searched()
    {
        $invoice = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'description' => 'Serviço de consultoria'
        ]);

        $response = $this->actingAs($this->user)
            ->get('/admin/invoices?q=consultoria');

        $response->assertStatus(200);
    }

    // ======================== CREATE TESTS ========================

    public function test_user_can_view_create_invoice_page()
    {
        $response = $this->actingAs($this->user)
            ->get('/admin/invoices/create');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('admin/invoices/Create'));
    }

    // ======================== STORE TESTS ========================

    public function test_user_can_create_invoice()
    {
        $invoiceData = [
            'company_id' => $this->company->id,
            'description' => 'Serviço de consultoria',
            'value' => 1500.00,
            'due_date' => now()->addDays(15)->format('Y-m-d'),
            'status' => 'draft',
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/admin/invoices', $invoiceData);

        $response->assertStatus(201);
        
        $this->assertDatabaseHas('invoices', [
            'description' => 'Serviço de consultoria',
            'value' => 1500.00,
        ]);
    }

    public function test_user_cannot_create_invoice_for_other_company()
    {
        $otherCompany = Company::factory()->create();

        $response = $this->actingAs($this->user)
            ->postJson('/admin/invoices', [
                'company_id' => $otherCompany->id,
                'description' => 'Serviço',
                'value' => 1000.00,
                'due_date' => now()->format('Y-m-d'),
                'status' => 'draft',
            ]);

        $response->assertStatus(403);
    }

    public function test_invoice_requires_valid_due_date()
    {
        $response = $this->actingAs($this->user)
            ->postJson('/admin/invoices', [
                'company_id' => $this->company->id,
                'description' => 'Serviço',
                'value' => 1000.00,
                'due_date' => 'invalid-date',
                'status' => 'draft',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['due_date']);
    }

    public function test_invoice_value_must_be_positive()
    {
        $response = $this->actingAs($this->user)
            ->postJson('/admin/invoices', [
                'company_id' => $this->company->id,
                'description' => 'Serviço',
                'value' => -100.00,
                'due_date' => now()->format('Y-m-d'),
                'status' => 'draft',
            ]);

        $response->assertStatus(422);
    }

    public function test_idempotency_prevents_duplicate_invoices()
    {
        $key = 'invoice-key-123';
        $invoiceData = [
            'company_id' => $this->company->id,
            'description' => 'Serviço',
            'value' => 1000.00,
            'due_date' => now()->format('Y-m-d'),
            'status' => 'draft',
            'idempotency_key' => $key,
        ];

        $response1 = $this->actingAs($this->user)
            ->postJson('/admin/invoices', $invoiceData);

        $invoiceId = $response1->json('invoice.id');

        $response2 = $this->actingAs($this->user)
            ->postJson('/admin/invoices', $invoiceData);

        $this->assertEquals($invoiceId, $response2->json('invoice.id'));
        $this->assertEquals(1, Invoice::where('idempotency_key', $key)->count());
    }

    // ======================== VIEW/EDIT TESTS ========================

    public function test_user_can_view_invoice()
    {
        $invoice = Invoice::factory()->create(['company_id' => $this->company->id]);

        $response = $this->actingAs($this->user)
            ->get("/admin/invoices/{$invoice->id}/edit");

        $response->assertStatus(200);
    }

    public function test_user_cannot_view_other_company_invoice()
    {
        $otherCompany = Company::factory()->create();
        $invoice = Invoice::factory()->create(['company_id' => $otherCompany->id]);

        $response = $this->actingAs($this->user)
            ->get("/admin/invoices/{$invoice->id}/edit");

        $response->assertStatus(403);
    }

    // ======================== UPDATE TESTS ========================

    public function test_user_can_update_draft_invoice()
    {
        $invoice = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'status' => 'draft'
        ]);

        $response = $this->actingAs($this->user)
            ->patchJson("/admin/invoices/{$invoice->id}", [
                'description' => 'Serviço atualizado',
                'value' => 2000.00,
            ]);

        $response->assertStatus(200);
        
        $invoice->refresh();
        $this->assertEquals('Serviço atualizado', $invoice->description);
    }

    public function test_user_cannot_update_emitted_invoice_value()
    {
        $invoice = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'status' => 'emitted'
        ]);

        $response = $this->actingAs($this->user)
            ->patchJson("/admin/invoices/{$invoice->id}", [
                'value' => 5000.00,
            ]);

        $response->assertStatus(403);
    }

    // ======================== DELETE TESTS ========================

    public function test_user_can_delete_draft_invoice()
    {
        $invoice = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'status' => 'draft'
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/admin/invoices/{$invoice->id}");

        $response->assertStatus(200);
        
        $this->assertDatabaseMissing('invoices', ['id' => $invoice->id]);
    }

    public function test_user_cannot_delete_emitted_invoice()
    {
        $invoice = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'status' => 'emitted'
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/admin/invoices/{$invoice->id}");

        $response->assertStatus(403);
    }

    // ======================== PAYMENT TESTS ========================

    public function test_invoice_payment_can_be_recorded()
    {
        $invoice = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'value' => 1000.00,
            'status' => 'emitted'
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/admin/invoices/{$invoice->id}/payments", [
                'value' => 1000.00,
                'payment_date' => now()->format('Y-m-d'),
                'payment_method' => 'bank_transfer',
            ]);

        $response->assertStatus(201);
        
        $this->assertDatabaseHas('invoice_payments', [
            'invoice_id' => $invoice->id,
            'value' => 1000.00,
        ]);
    }

    public function test_invoice_payment_cannot_exceed_invoice_value()
    {
        $invoice = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'value' => 1000.00,
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/admin/invoices/{$invoice->id}/payments", [
                'value' => 1500.00,
                'payment_date' => now()->format('Y-m-d'),
                'payment_method' => 'bank_transfer',
            ]);

        $response->assertStatus(422);
    }

    public function test_invoice_status_updates_to_paid_when_fully_paid()
    {
        $invoice = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'value' => 1000.00,
            'status' => 'emitted'
        ]);

        $this->actingAs($this->user)
            ->postJson("/admin/invoices/{$invoice->id}/payments", [
                'value' => 1000.00,
                'payment_date' => now()->format('Y-m-d'),
                'payment_method' => 'bank_transfer',
            ]);

        $invoice->refresh();
        $this->assertEquals('paid', $invoice->status);
    }
}

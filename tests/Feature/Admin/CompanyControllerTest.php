<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->admin = User::factory()->admin()->create();
        $this->user = User::factory()->user()->create();
    }

    // ======================== INDEX TESTS ========================

    public function test_admin_can_view_companies_index()
    {
        $response = $this->actingAs($this->admin)
            ->get('/admin/companies');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('admin/companies/index'));
    }

    public function test_user_cannot_view_companies_index()
    {
        $response = $this->actingAs($this->user)
            ->get('/admin/companies');

        $response->assertStatus(403);
    }

    public function test_companies_index_shows_all_companies()
    {
        Company::factory(5)->create();

        $response = $this->actingAs($this->admin)
            ->get('/admin/companies');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => 
            $page->has('companies.meta')
        );
    }

    public function test_companies_can_be_searched_by_name()
    {
        $company = Company::factory()->create(['name' => 'Tech Solutions Ltda']);

        $response = $this->actingAs($this->admin)
            ->get('/admin/companies?q=Tech');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => 
            $page->where('q', 'Tech')
        );
    }

    public function test_companies_can_be_searched_by_cnpj()
    {
        $company = Company::factory()->create(['cnpj' => '12345678000190']);

        $response = $this->actingAs($this->admin)
            ->get('/admin/companies?q=12345678000190');

        $response->assertStatus(200);
    }

    // ======================== CREATE TESTS ========================

    public function test_admin_can_view_create_company_page()
    {
        $response = $this->actingAs($this->admin)
            ->get('/admin/companies/create');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('admin/company/create'));
    }

    public function test_user_cannot_view_create_company_page()
    {
        $response = $this->actingAs($this->user)
            ->get('/admin/companies/create');

        $response->assertStatus(403);
    }

    // ======================== STORE TESTS ========================

    public function test_admin_can_create_company()
    {
        $companyData = [
            'name' => 'Tech Solutions Ltda',
            'cnpj' => '12345678000190',
            'email' => 'contato@techsolutions.com',
            'phone' => '3133334444',
            'website' => 'https://techsolutions.com',
            'address' => 'Rua Principal, 123',
            'city' => 'Belo Horizonte',
            'state' => 'MG',
            'zip_code' => '30130-100',
        ];

        $response = $this->actingAs($this->admin)
            ->postJson('/admin/companies', $companyData);

        $response->assertStatus(201);
        
        $this->assertDatabaseHas('companies', [
            'name' => 'Tech Solutions Ltda',
            'cnpj' => '12345678000190',
        ]);
    }

    public function test_company_cnpj_must_be_unique()
    {
        $company = Company::factory()->create(['cnpj' => '12345678000190']);

        $response = $this->actingAs($this->admin)
            ->postJson('/admin/companies', [
                'name' => 'Outra Empresa',
                'cnpj' => '12345678000190',
                'email' => 'outra@example.com',
                'phone' => '31999999999',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['cnpj']);
    }

    public function test_company_email_must_be_valid()
    {
        $response = $this->actingAs($this->admin)
            ->postJson('/admin/companies', [
                'name' => 'Empresa Teste',
                'cnpj' => '12345678000190',
                'email' => 'invalid-email',
                'phone' => '31999999999',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    public function test_company_phone_must_be_valid()
    {
        $response = $this->actingAs($this->admin)
            ->postJson('/admin/companies', [
                'name' => 'Empresa Teste',
                'cnpj' => '12345678000190',
                'email' => 'contato@example.com',
                'phone' => 'abc123',
            ]);

        $response->assertStatus(422);
    }

    public function test_cnpj_is_cleaned_and_normalized()
    {
        $response = $this->actingAs($this->admin)
            ->postJson('/admin/companies', [
                'name' => 'Empresa Teste',
                'cnpj' => '12.345.678/0001-90', // CNPJ formatado
                'email' => 'contato@example.com',
                'phone' => '31999999999',
            ]);

        $response->assertStatus(201);
        
        // Verificar que CNPJ foi armazenado sem formatação
        $this->assertDatabaseHas('companies', [
            'cnpj' => '12345678000190',
        ]);
    }

    public function test_idempotency_prevents_duplicate_companies()
    {
        $key = 'company-key-123';
        $companyData = [
            'name' => 'Tech Solutions Ltda',
            'cnpj' => '12345678000190',
            'email' => 'contato@techsolutions.com',
            'phone' => '3133334444',
            'idempotency_key' => $key,
        ];

        $response1 = $this->actingAs($this->admin)
            ->postJson('/admin/companies', $companyData);

        $companyId = $response1->json('company.id');

        $response2 = $this->actingAs($this->admin)
            ->postJson('/admin/companies', $companyData);

        $this->assertEquals($companyId, $response2->json('company.id'));
        $this->assertEquals(1, Company::where('idempotency_key', $key)->count());
    }

    // ======================== VIEW/EDIT TESTS ========================

    public function test_admin_can_view_company_details()
    {
        $company = Company::factory()->create();

        $response = $this->actingAs($this->admin)
            ->get("/admin/companies/{$company->id}/edit");

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('admin/company/edit'));
    }

    public function test_user_cannot_view_company_edit_page()
    {
        $company = Company::factory()->create();

        $response = $this->actingAs($this->user)
            ->get("/admin/companies/{$company->id}/edit");

        $response->assertStatus(403);
    }

    // ======================== UPDATE TESTS ========================

    public function test_admin_can_update_company()
    {
        $company = Company::factory()->create();

        $response = $this->actingAs($this->admin)
            ->patchJson("/admin/companies/{$company->id}", [
                'name' => 'Novo Nome Empresa',
                'phone' => '31999999999',
            ]);

        $response->assertStatus(200);
        
        $company->refresh();
        $this->assertEquals('Novo Nome Empresa', $company->name);
        $this->assertEquals('31999999999', $company->phone);
    }

    public function test_company_update_validates_email()
    {
        $company = Company::factory()->create();

        $response = $this->actingAs($this->admin)
            ->patchJson("/admin/companies/{$company->id}", [
                'email' => 'invalid-email',
            ]);

        $response->assertStatus(422);
    }

    public function test_cannot_change_cnpj_to_duplicate()
    {
        $company1 = Company::factory()->create(['cnpj' => '11111111000190']);
        $company2 = Company::factory()->create(['cnpj' => '22222222000190']);

        $response = $this->actingAs($this->admin)
            ->patchJson("/admin/companies/{$company1->id}", [
                'cnpj' => '22222222000190',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['cnpj']);
    }

    // ======================== DELETE TESTS ========================

    public function test_admin_can_delete_company_without_data()
    {
        $company = Company::factory()->create();

        $response = $this->actingAs($this->admin)
            ->deleteJson("/admin/companies/{$company->id}");

        $response->assertStatus(200);
        
        $this->assertDatabaseMissing('companies', ['id' => $company->id]);
    }

    public function test_cannot_delete_company_with_invoices()
    {
        $company = Company::factory()->create();
        // Criar fatura relacionada
        \App\Models\Invoice::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($this->admin)
            ->deleteJson("/admin/companies/{$company->id}");

        $response->assertStatus(403);
    }

    public function test_cannot_delete_company_with_expenses()
    {
        $company = Company::factory()->create();
        // Criar despesa relacionada
        \App\Models\Expense::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($this->admin)
            ->deleteJson("/admin/companies/{$company->id}");

        $response->assertStatus(403);
    }

    public function test_cannot_delete_company_with_users()
    {
        $company = Company::factory()->create();
        $user = User::factory()->user()->create();
        $user->companies()->attach($company->id);

        $response = $this->actingAs($this->admin)
            ->deleteJson("/admin/companies/{$company->id}");

        $response->assertStatus(403);
    }

    // ======================== COMPANY USERS TESTS ========================

    public function test_admin_can_view_company_users()
    {
        $company = Company::factory()->create();
        $user = User::factory()->user()->create();
        $user->companies()->attach($company->id, ['role' => 'member']);

        $response = $this->actingAs($this->admin)
            ->get("/admin/companies/{$company->id}/users");

        $response->assertStatus(200);
    }

    public function test_admin_can_add_user_to_company()
    {
        $company = Company::factory()->create();
        $user = User::factory()->user()->create();

        $response = $this->actingAs($this->admin)
            ->postJson("/admin/companies/{$company->id}/users", [
                'user_id' => $user->id,
                'role' => 'member',
            ]);

        $response->assertStatus(201);
        
        $this->assertTrue(
            $user->companies()->where('company_id', $company->id)->exists()
        );
    }

    public function test_user_cannot_be_added_twice_to_same_company()
    {
        $company = Company::factory()->create();
        $user = User::factory()->user()->create();
        $user->companies()->attach($company->id, ['role' => 'member']);

        $response = $this->actingAs($this->admin)
            ->postJson("/admin/companies/{$company->id}/users", [
                'user_id' => $user->id,
                'role' => 'owner',
            ]);

        $response->assertStatus(422);
    }

    public function test_admin_can_remove_user_from_company()
    {
        $company = Company::factory()->create();
        $user = User::factory()->user()->create();
        $user->companies()->attach($company->id, ['role' => 'member']);

        $response = $this->actingAs($this->admin)
            ->deleteJson("/admin/companies/{$company->id}/users/{$user->id}");

        $response->assertStatus(200);
        
        $this->assertFalse(
            $user->companies()->where('company_id', $company->id)->exists()
        );
    }
}

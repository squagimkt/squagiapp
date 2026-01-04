<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\Company;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Company $company;
    protected ExpenseCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->user()->create();
        $this->company = Company::factory()->create();
        $this->category = ExpenseCategory::factory()->create();
        
        // Vincular usuário à empresa
        $this->user->companies()->attach($this->company->id, ['role' => 'member']);
    }

    // ======================== INDEX TESTS ========================

    public function test_user_can_view_expenses_index()
    {
        $response = $this->actingAs($this->user)
            ->get('/admin/expenses');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('admin/expenses/index'));
    }

    public function test_expenses_are_filtered_by_company()
    {
        Expense::factory(3)->create(['company_id' => $this->company->id]);
        
        $otherCompany = Company::factory()->create();
        Expense::factory(2)->create(['company_id' => $otherCompany->id]);

        $response = $this->actingAs($this->user)
            ->get('/admin/expenses');

        $response->assertStatus(200);
        // Verificar que apenas expenses da company do usuário aparecem
        $response->assertInertia(fn ($page) => 
            $page->where('company_id', (string)$this->company->id)
        );
    }

    public function test_expenses_can_be_filtered_by_category()
    {
        $category1 = ExpenseCategory::factory()->create();
        $category2 = ExpenseCategory::factory()->create();
        
        Expense::factory(3)->create([
            'company_id' => $this->company->id,
            'expense_category_id' => $category1->id
        ]);
        Expense::factory(2)->create([
            'company_id' => $this->company->id,
            'expense_category_id' => $category2->id
        ]);

        $response = $this->actingAs($this->user)
            ->get('/admin/expenses?category=' . $category1->id);

        $response->assertStatus(200);
    }

    public function test_expenses_can_be_filtered_by_date_range()
    {
        Expense::factory(3)->create([
            'company_id' => $this->company->id,
            'date' => now()->subDays(10)->format('Y-m-d')
        ]);
        
        Expense::factory(2)->create([
            'company_id' => $this->company->id,
            'date' => now()->addDays(10)->format('Y-m-d')
        ]);

        $startDate = now()->subDays(15)->format('Y-m-d');
        $endDate = now()->format('Y-m-d');
        
        $response = $this->actingAs($this->user)
            ->get("/admin/expenses?start_date={$startDate}&end_date={$endDate}");

        $response->assertStatus(200);
    }

    // ======================== CREATE TESTS ========================

    public function test_user_can_view_create_expense_page()
    {
        $response = $this->actingAs($this->user)
            ->get('/admin/expenses/create');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('admin/expenses/create'));
    }

    // ======================== STORE TESTS ========================

    public function test_user_can_create_expense()
    {
        $expenseData = [
            'company_id' => $this->company->id,
            'expense_category_id' => $this->category->id,
            'description' => 'Aluguel do escritório',
            'value' => 2000.00,
            'date' => now()->format('Y-m-d'),
            'payment_method' => 'bank_transfer',
            'notes' => 'Pagamento mensal',
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/admin/expenses', $expenseData);

        $response->assertStatus(201);
        
        $this->assertDatabaseHas('expenses', [
            'description' => 'Aluguel do escritório',
            'value' => 2000.00,
        ]);
    }

    public function test_user_cannot_create_expense_for_other_company()
    {
        $otherCompany = Company::factory()->create();

        $response = $this->actingAs($this->user)
            ->postJson('/admin/expenses', [
                'company_id' => $otherCompany->id,
                'expense_category_id' => $this->category->id,
                'description' => 'Despesa',
                'value' => 1000.00,
                'date' => now()->format('Y-m-d'),
                'payment_method' => 'cash',
            ]);

        $response->assertStatus(403);
    }

    public function test_expense_requires_valid_date()
    {
        $response = $this->actingAs($this->user)
            ->postJson('/admin/expenses', [
                'company_id' => $this->company->id,
                'expense_category_id' => $this->category->id,
                'description' => 'Despesa',
                'value' => 1000.00,
                'date' => 'invalid-date',
                'payment_method' => 'cash',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['date']);
    }

    public function test_expense_value_must_be_positive()
    {
        $response = $this->actingAs($this->user)
            ->postJson('/admin/expenses', [
                'company_id' => $this->company->id,
                'expense_category_id' => $this->category->id,
                'description' => 'Despesa',
                'value' => -100.00,
                'date' => now()->format('Y-m-d'),
                'payment_method' => 'cash',
            ]);

        $response->assertStatus(422);
    }

    public function test_idempotency_prevents_duplicate_expenses()
    {
        $key = 'expense-key-123';
        $expenseData = [
            'company_id' => $this->company->id,
            'expense_category_id' => $this->category->id,
            'description' => 'Despesa duplicada',
            'value' => 500.00,
            'date' => now()->format('Y-m-d'),
            'payment_method' => 'cash',
            'idempotency_key' => $key,
        ];

        $response1 = $this->actingAs($this->user)
            ->postJson('/admin/expenses', $expenseData);

        $expenseId = $response1->json('expense.id');

        $response2 = $this->actingAs($this->user)
            ->postJson('/admin/expenses', $expenseData);

        $this->assertEquals($expenseId, $response2->json('expense.id'));
        $this->assertEquals(1, Expense::where('idempotency_key', $key)->count());
    }

    // ======================== UPDATE TESTS ========================

    public function test_user_can_update_expense()
    {
        $expense = Expense::factory()->create(['company_id' => $this->company->id]);

        $response = $this->actingAs($this->user)
            ->patchJson("/admin/expenses/{$expense->id}", [
                'description' => 'Descrição atualizada',
                'value' => 3000.00,
            ]);

        $response->assertStatus(200);
        
        $expense->refresh();
        $this->assertEquals('Descrição atualizada', $expense->description);
        $this->assertEquals(3000.00, $expense->value);
    }

    public function test_user_cannot_update_other_company_expense()
    {
        $otherCompany = Company::factory()->create();
        $expense = Expense::factory()->create(['company_id' => $otherCompany->id]);

        $response = $this->actingAs($this->user)
            ->patchJson("/admin/expenses/{$expense->id}", [
                'description' => 'Hackeado',
            ]);

        $response->assertStatus(403);
    }

    // ======================== DELETE TESTS ========================

    public function test_user_can_delete_expense()
    {
        $expense = Expense::factory()->create(['company_id' => $this->company->id]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/admin/expenses/{$expense->id}");

        $response->assertStatus(200);
        
        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
    }

    public function test_user_cannot_delete_other_company_expense()
    {
        $otherCompany = Company::factory()->create();
        $expense = Expense::factory()->create(['company_id' => $otherCompany->id]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/admin/expenses/{$expense->id}");

        $response->assertStatus(403);
    }

    // ======================== RECURRENCE TESTS ========================

    public function test_expense_can_have_recurrence()
    {
        $expenseData = [
            'company_id' => $this->company->id,
            'expense_category_id' => $this->category->id,
            'description' => 'Aluguel',
            'value' => 2000.00,
            'date' => now()->format('Y-m-d'),
            'payment_method' => 'bank_transfer',
            'is_recurring' => true,
            'recurrence_type' => 'monthly',
            'recurrence_end_date' => now()->addMonths(12)->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/admin/expenses', $expenseData);

        $response->assertStatus(201);
        
        $this->assertDatabaseHas('expenses', [
            'description' => 'Aluguel',
            'is_recurring' => true,
            'recurrence_type' => 'monthly',
        ]);
    }

    public function test_recurrence_end_date_is_after_start_date()
    {
        $response = $this->actingAs($this->user)
            ->postJson('/admin/expenses', [
                'company_id' => $this->company->id,
                'expense_category_id' => $this->category->id,
                'description' => 'Despesa',
                'value' => 1000.00,
                'date' => now()->addMonth()->format('Y-m-d'),
                'payment_method' => 'cash',
                'is_recurring' => true,
                'recurrence_type' => 'monthly',
                'recurrence_end_date' => now()->format('Y-m-d'),
            ]);

        $response->assertStatus(422);
    }

    // ======================== SEARCH TESTS ========================

    public function test_expenses_can_be_searched_by_description()
    {
        Expense::factory()->create([
            'company_id' => $this->company->id,
            'description' => 'Aluguel do escritório principal'
        ]);

        $response = $this->actingAs($this->user)
            ->get('/admin/expenses?q=aluguel');

        $response->assertStatus(200);
    }
}

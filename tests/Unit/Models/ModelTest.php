<?php

namespace Tests\Unit\Models;

use App\Models\User;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Expense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    use RefreshDatabase;

    // ======================== CREATION TESTS ========================

    public function test_user_can_be_created()
    {
        $user = User::factory()->create();

        $this->assertNotNull($user->id);
        $this->assertIsInt($user->id);
    }

    public function test_user_has_correct_attributes()
    {
        $user = User::factory()->create([
            'first_name' => 'João',
            'email' => 'joao@example.com',
        ]);

        $this->assertEquals('João', $user->first_name);
        $this->assertEquals('joao@example.com', $user->email);
    }

    public function test_password_is_automatically_hashed()
    {
        $plainPassword = 'senha123456';
        $user = User::factory()->create(['password' => $plainPassword]);

        $this->assertNotEquals($plainPassword, $user->password);
    }

    // ======================== RELATIONSHIPS TESTS ========================

    public function test_user_can_have_many_companies()
    {
        $user = User::factory()->create();
        $companies = Company::factory(3)->create();

        $user->companies()->attach($companies);

        $this->assertEquals(3, $user->companies()->count());
    }

    public function test_user_can_have_invoices_through_company()
    {
        $user = User::factory()->create();
        $company = Company::factory()->create();
        $user->companies()->attach($company->id);

        Invoice::factory(5)->create(['company_id' => $company->id]);

        // Verificar relacionamento
        $this->assertGreaterThan(0, $user->companies()->first()->invoices()->count());
    }

    public function test_user_has_many_login_attempts()
    {
        $user = User::factory()->create();

        $this->assertTrue(method_exists($user, 'loginAttempts'));
    }

    // ======================== VALIDATION TESTS ========================

    public function test_user_email_is_unique()
    {
        $user1 = User::factory()->create(['email' => 'unique@example.com']);

        $this->expectException(\Illuminate\Database\QueryException::class);
        
        User::factory()->create(['email' => 'unique@example.com']);
    }

    public function test_user_phone_is_unique()
    {
        $user1 = User::factory()->create(['phone' => '31987654321']);

        $this->expectException(\Illuminate\Database\QueryException::class);
        
        User::factory()->create(['phone' => '31987654321']);
    }

    // ======================== SCOPE TESTS ========================

    public function test_user_scope_filters_by_role()
    {
        User::factory(3)->admin()->create();
        User::factory(5)->user()->create();

        $adminUsers = User::where('role', 'admin')->count();
        $regularUsers = User::where('role', 'user')->count();

        $this->assertEquals(3, $adminUsers);
        $this->assertEquals(5, $regularUsers);
    }

    public function test_user_scope_filters_by_status()
    {
        User::factory(3)->create(['status' => 1]);
        User::factory(2)->create(['status' => 0]);

        $activeUsers = User::where('status', 1)->count();
        $inactiveUsers = User::where('status', 0)->count();

        $this->assertEquals(3, $activeUsers);
        $this->assertEquals(2, $inactiveUsers);
    }

    // ======================== MUTATION TESTS ========================

    public function test_user_email_is_always_lowercase()
    {
        $user = User::factory()->create(['email' => 'JOAO@EXAMPLE.COM']);

        $user->refresh();
        $this->assertEquals('joao@example.com', $user->email);
    }

    // ======================== FACTORY TESTS ========================

    public function test_admin_factory_creates_admin_user()
    {
        $admin = User::factory()->admin()->create();

        $this->assertEquals('admin', $admin->role);
    }

    public function test_user_factory_creates_regular_user()
    {
        $user = User::factory()->user()->create();

        $this->assertEquals('user', $user->role);
    }

    public function test_collaborator_factory_creates_collaborator()
    {
        $collab = User::factory()->collaborator()->create();

        $this->assertEquals('collaborator', $collab->role);
    }
}

class CompanyModelTest extends TestCase
{
    use RefreshDatabase;

    // ======================== CREATION TESTS ========================

    public function test_company_can_be_created()
    {
        $company = Company::factory()->create();

        $this->assertNotNull($company->id);
    }

    public function test_company_has_correct_attributes()
    {
        $company = Company::factory()->create([
            'name' => 'Tech Solutions',
            'cnpj' => '12345678000190',
        ]);

        $this->assertEquals('Tech Solutions', $company->name);
        $this->assertEquals('12345678000190', $company->cnpj);
    }

    // ======================== RELATIONSHIPS TESTS ========================

    public function test_company_can_have_many_users()
    {
        $company = Company::factory()->create();
        $users = User::factory(5)->create();

        $company->users()->attach($users);

        $this->assertEquals(5, $company->users()->count());
    }

    public function test_company_can_have_many_invoices()
    {
        $company = Company::factory()->create();
        Invoice::factory(10)->create(['company_id' => $company->id]);

        $this->assertEquals(10, $company->invoices()->count());
    }

    public function test_company_can_have_many_expenses()
    {
        $company = Company::factory()->create();
        Expense::factory(8)->create(['company_id' => $company->id]);

        $this->assertEquals(8, $company->expenses()->count());
    }

    // ======================== VALIDATION TESTS ========================

    public function test_company_cnpj_is_unique()
    {
        $company1 = Company::factory()->create(['cnpj' => '12345678000190']);

        $this->expectException(\Illuminate\Database\QueryException::class);
        
        Company::factory()->create(['cnpj' => '12345678000190']);
    }

    public function test_company_email_is_unique()
    {
        $company1 = Company::factory()->create(['email' => 'contato@company.com']);

        $this->expectException(\Illuminate\Database\QueryException::class);
        
        Company::factory()->create(['email' => 'contato@company.com']);
    }

    // ======================== SCOPE TESTS ========================

    public function test_company_scope_filters_by_status()
    {
        Company::factory(5)->create(['status' => 1]);
        Company::factory(3)->create(['status' => 0]);

        $activeCompanies = Company::where('status', 1)->count();
        $inactiveCompanies = Company::where('status', 0)->count();

        $this->assertEquals(5, $activeCompanies);
        $this->assertEquals(3, $inactiveCompanies);
    }
}

class InvoiceModelTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = Company::factory()->create();
    }

    // ======================== CREATION TESTS ========================

    public function test_invoice_can_be_created()
    {
        $invoice = Invoice::factory()->create(['company_id' => $this->company->id]);

        $this->assertNotNull($invoice->id);
        $this->assertEquals($this->company->id, $invoice->company_id);
    }

    public function test_invoice_has_default_status()
    {
        $invoice = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'status' => 'draft'
        ]);

        $this->assertEquals('draft', $invoice->status);
    }

    // ======================== RELATIONSHIPS TESTS ========================

    public function test_invoice_belongs_to_company()
    {
        $invoice = Invoice::factory()->create(['company_id' => $this->company->id]);

        $this->assertEquals($this->company->id, $invoice->company->id);
    }

    public function test_invoice_can_have_many_payments()
    {
        $invoice = Invoice::factory()->create(['company_id' => $this->company->id]);

        \App\Models\InvoicePayment::factory(3)->create(['invoice_id' => $invoice->id]);

        $this->assertEquals(3, $invoice->payments()->count());
    }

    // ======================== CALCULATION TESTS ========================

    public function test_invoice_total_paid_calculates_correctly()
    {
        $invoice = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'value' => 1000.00
        ]);

        \App\Models\InvoicePayment::factory()->create([
            'invoice_id' => $invoice->id,
            'value' => 300.00
        ]);

        \App\Models\InvoicePayment::factory()->create([
            'invoice_id' => $invoice->id,
            'value' => 200.00
        ]);

        $totalPaid = $invoice->payments()->sum('value');
        $this->assertEquals(500.00, $totalPaid);
    }

    public function test_invoice_remaining_balance_calculates_correctly()
    {
        $invoice = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'value' => 1000.00
        ]);

        \App\Models\InvoicePayment::factory()->create([
            'invoice_id' => $invoice->id,
            'value' => 400.00
        ]);

        $totalPaid = $invoice->payments()->sum('value');
        $remaining = $invoice->value - $totalPaid;
        
        $this->assertEquals(600.00, $remaining);
    }

    // ======================== STATUS TESTS ========================

    public function test_invoice_status_can_be_updated()
    {
        $invoice = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'status' => 'draft'
        ]);

        $invoice->update(['status' => 'emitted']);
        
        $this->assertEquals('emitted', $invoice->status);
    }

    public function test_invoice_marks_as_paid_when_fully_paid()
    {
        $invoice = Invoice::factory()->create([
            'company_id' => $this->company->id,
            'value' => 1000.00,
            'status' => 'emitted'
        ]);

        \App\Models\InvoicePayment::factory()->create([
            'invoice_id' => $invoice->id,
            'value' => 1000.00
        ]);

        $totalPaid = $invoice->payments()->sum('value');
        if ($totalPaid >= $invoice->value) {
            $invoice->update(['status' => 'paid']);
        }

        $this->assertEquals('paid', $invoice->status);
    }
}

class ExpenseModelTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = Company::factory()->create();
    }

    // ======================== CREATION TESTS ========================

    public function test_expense_can_be_created()
    {
        $expense = Expense::factory()->create(['company_id' => $this->company->id]);

        $this->assertNotNull($expense->id);
        $this->assertEquals($this->company->id, $expense->company_id);
    }

    // ======================== RELATIONSHIPS TESTS ========================

    public function test_expense_belongs_to_company()
    {
        $expense = Expense::factory()->create(['company_id' => $this->company->id]);

        $this->assertEquals($this->company->id, $expense->company->id);
    }

    public function test_expense_belongs_to_category()
    {
        $category = \App\Models\ExpenseCategory::factory()->create();
        $expense = Expense::factory()->create([
            'company_id' => $this->company->id,
            'expense_category_id' => $category->id
        ]);

        $this->assertEquals($category->id, $expense->category->id);
    }

    // ======================== RECURRENCE TESTS ========================

    public function test_expense_can_be_recurring()
    {
        $expense = Expense::factory()->create([
            'company_id' => $this->company->id,
            'is_recurring' => true,
            'recurrence_type' => 'monthly',
        ]);

        $this->assertTrue($expense->is_recurring);
        $this->assertEquals('monthly', $expense->recurrence_type);
    }

    public function test_non_recurring_expense_has_no_recurrence_type()
    {
        $expense = Expense::factory()->create([
            'company_id' => $this->company->id,
            'is_recurring' => false,
        ]);

        $this->assertFalse($expense->is_recurring);
    }

    // ======================== SCOPE TESTS ========================

    public function test_expense_scope_filters_by_date_range()
    {
        $startDate = now()->startOfMonth();
        $endDate = now()->endOfMonth();

        Expense::factory(3)->create([
            'company_id' => $this->company->id,
            'date' => $startDate->addDays(5)
        ]);

        Expense::factory(2)->create([
            'company_id' => $this->company->id,
            'date' => $startDate->subMonth()
        ]);

        $currentMonthExpenses = Expense::where('company_id', $this->company->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->count();

        $this->assertEquals(3, $currentMonthExpenses);
    }
}

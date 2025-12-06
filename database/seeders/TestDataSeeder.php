<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Company;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Estimate;
use App\Models\ExpenseCategory;
use Illuminate\Support\Str;

class TestDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Ensure categories exist
        if (ExpenseCategory::count() === 0) {
            ExpenseCategory::factory()->count(5)->create();
        }

        // Create 50 companies
        $companies = Company::factory()->count(50)->create()->all();

        // Create 50 users and attach to random companies
        $users = User::factory()->count(50)->create()->each(function ($user) use ($companies) {
            // randomly attach company via company_id if attribute exists; otherwise, create company_user relationship
            $company = $companies[array_rand($companies)];
            if (schema_exists_column('users', 'company_id')) {
                $user->company_id = $company->id;
                $user->save();
            }
        });

        // Create 30 expenses with variations
        $expenseCategories = ExpenseCategory::all();
        $expenses = [];
        for ($i = 0; $i < 30; $i++) {
            $company = $companies[array_rand($companies)];
            $user = $users->random();
            $category = $expenseCategories->random();

            $data = [
                'name' => 'Despesa de teste ' . ($i + 1),
                'type' => ($i % 3 === 0) ? 'fixa' : 'variável',
                'status' => ($i % 4 === 0) ? 'paid' : (($i % 4 === 1) ? 'pending' : (($i % 4 === 2) ? 'canceled' : 'refund')),
                'payment_limit_date' => now()->subDays(rand(0, 30))->format('Y-m-d'),
                'category_id' => $category->id,
                'value' => rand(1000, 200000) / 100,
                'user_id' => $user->id,
                'company_id' => $company->id,
            ];

            $expense = Expense::create($data);
            $expenses[] = $expense;
        }

        // Create invoices and estimates and link them
        $estimates = [];
        $invoices = [];

        // Create 60 estimates (some will be linked to invoices)
        for ($e = 0; $e < 60; $e++) {
            $company = $companies[array_rand($companies)];
            $estimate = Estimate::create([
                'company_id' => $company->id,
                'hash' => Str::random(24),
                'status' => ['pending','accepted','rejected','expired'][array_rand([0,1,2,3])],
                'total' => rand(1000, 500000) / 100,
                'subtotal' => rand(500, 400000) / 100,
            ]);
            $estimates[] = $estimate;
        }

        // Create 50 invoices and link some to estimates and expenses
        for ($i = 0; $i < 50; $i++) {
            $company = $companies[array_rand($companies)];
            $invoice = Invoice::create([
                'company_id' => $company->id,
                'hash' => Str::random(24),
                'status' => ['pending','paid','partial','canceled'][array_rand([0,1,2,3])],
                'total' => rand(1000, 1000000) / 100,
                'subtotal' => rand(500, 900000) / 100,
            ]);
            $invoices[] = $invoice;

            // Randomly link an estimate to this invoice
            if (rand(0, 1) && schema_exists_column('estimates', 'invoice_id')) {
                $estimate = $estimates[array_rand($estimates)];
                $estimate->invoice_id = $invoice->id;
                $estimate->save();
            }

            // Randomly link an expense to this invoice (simulate expense paid by invoice)
            if (rand(0, 2) === 0 && schema_exists_column('expenses', 'invoice_id')) {
                $expense = $expenses[array_rand($expenses)];
                $expense->invoice_id = $invoice->id ?? null;
                $expense->save();
            }
        }

        // Additional variations: ensure every estimate status exists
        foreach (['pending','accepted','rejected','expired'] as $idx => $st) {
            if (isset($estimates[$idx])) {
                $estimates[$idx]->status = $st;
                $estimates[$idx]->save();
            }
        }

        $this->command->info('Test data seeded: ' . count($users) . ' users, ' . count($companies) . ' companies, ' . count($expenses) . ' expenses, ' . count($invoices) . ' invoices, ' . count($estimates) . ' estimates.');
    }
}

// helper function to check column existence because factories may differ
if (!function_exists('schema_exists_column')) {
    function schema_exists_column($table, $column)
    {
        try {
            return \Schema::hasColumn($table, $column);
        } catch (\Throwable $e) {
            return false;
        }
    }
}

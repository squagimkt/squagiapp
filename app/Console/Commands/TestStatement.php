<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;

class TestStatement extends Command
{
    protected $signature = 'test:statement';
    protected $description = 'Test the statement endpoint';

    public function handle()
    {
        $user = \App\Models\User::where('email', 'cesar@squagi.com.br')->first();
        
        if (!$user) {
            $this->error('User not found');
            return;
        }

        $this->info('Testing statement endpoint...');
        $this->info("User: {$user->email}");
        $this->info("Role: {$user->role}");
        $this->info("Company ID: {$user->company_id}");

        // Simular a lógica do controller
        $isAdmin = $user->role === 'admin';
        
        // Se for admin sem company_id, busca TODAS as empresas
        $companyIds = $isAdmin && !$user->company_id 
            ? \App\Models\Company::pluck('id')->toArray()
            : ($user->company_id ? [$user->company_id] : []);

        $this->info('Companies to search: ' . json_encode($companyIds));

        // Buscar faturas pagas
        $invoices = \App\Models\Invoice::whereIn('company_id', $companyIds)
            ->where('status', 'paid')
            ->whereBetween('date', [
                Carbon::parse('2026-01-01')->startOfDay(),
                Carbon::parse('2026-01-31')->endOfDay()
            ])
            ->select('id', 'date', 'value', 'company_id')
            ->get();

        // Buscar despesas pagas (com payments)
        $expenses = \App\Models\Expense::whereIn('company_id', $companyIds)
            ->where('status', 'paid')
            ->whereBetween('payment_limit_date', [
                Carbon::parse('2026-01-01')->startOfDay(),
                Carbon::parse('2026-01-31')->endOfDay()
            ])
            ->withCount('payments')
            ->select('id', 'name', 'value', 'company_id', 'payment_limit_date')
            ->get();

        $this->info("Invoices found: {$invoices->count()}");
        $this->info("Expenses found: {$expenses->count()}");
        
        // Combinar dados
        $data = [];
        
        foreach ($invoices as $invoice) {
            $data[] = [
                'id' => 'INV-' . $invoice->id,
                'date' => $invoice->date,
                'type' => 'invoice',
                'value' => $invoice->value,
                'company_id' => $invoice->company_id,
            ];
        }

        foreach ($expenses as $expense) {
            $data[] = [
                'id' => 'EXP-' . $expense->id,
                'date' => $expense->payment_limit_date,
                'type' => 'expense',
                'value' => $expense->value,
                'company_id' => $expense->company_id,
            ];
        }

        $this->info("\n=== COMBINED DATA ===");
        $this->info(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}


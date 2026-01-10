<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\Expense;
use Carbon\Carbon;
use Illuminate\Console\Command;

class DebugStatement extends Command
{
    protected $signature = 'debug:statement';
    protected $description = 'Debug financial statement data';

    public function handle()
    {
        $startDate = now()->startOfMonth();
        $endDate = now()->endOfMonth();

        $this->info("\n=== DEBUG FINANCIAL STATEMENT ===");
        $this->info("Período: " . $startDate->format('Y-m-d') . " a " . $endDate->format('Y-m-d'));

        $user = \App\Models\User::first();
        if (!$user) {
            $this->error("❌ Nenhum usuário encontrado");
            return;
        }

        $this->info("👤 Usuário: " . $user->email);
        $this->info("🏢 Company ID: " . ($user->company_id ?: 'NULL'));
        $this->info("👑 Role: " . $user->role);

        $isAdmin = $user->role === 'admin';
        
        // Se for admin sem company_id, busca TODAS as empresas
        $companyIds = $isAdmin && !$user->company_id 
            ? \App\Models\Company::pluck('id')->toArray()
            : ($user->company_id ? [$user->company_id] : []);

        $this->info("🏢 Companies para buscar: " . implode(', ', $companyIds));

        if (empty($companyIds)) {
            $this->warn("⚠️  Nenhuma empresa encontrada");
            return;
        }

        // Invoices
        $paidInvoices = Invoice::whereIn('company_id', $companyIds)
            ->where('status', 'paid')
            ->whereBetween('date', [$startDate, $endDate])
            ->get();

        $this->line("\n📊 FATURAS PAGAS");
        $this->info("Total: " . $paidInvoices->count());
        foreach ($paidInvoices->take(3) as $inv) {
            $this->line("  - ID: {$inv->id}, Data: {$inv->date}, Valor: R$ " . number_format($inv->value, 2, ',', '.'));
        }
        if ($paidInvoices->count() > 3) {
            $this->line("  ... e mais " . ($paidInvoices->count() - 3));
        }

        // Expenses
        $paidExpenses = Expense::whereIn('company_id', $companyIds)
            ->where('status', 'paid')
            ->whereBetween('payment_limit_date', [$startDate, $endDate])
            ->with('payments')
            ->get();

        $this->line("\n💰 DESPESAS PAGAS");
        $this->info("Total: " . $paidExpenses->count());
        foreach ($paidExpenses->take(3) as $exp) {
            $this->line("  - ID: {$exp->id}, Descrição: {$exp->comment}, Valor: R$ " . number_format($exp->value, 2, ',', '.') . ", Payments: " . $exp->payments->count());
        }
        if ($paidExpenses->count() > 3) {
            $this->line("  ... e mais " . ($paidExpenses->count() - 3));
        }

        $total = $paidInvoices->count() + $paidExpenses->count();
        $this->info("\n✅ Total de transações: " . $total);
        
        if ($total === 0) {
            $this->warn("\n⚠️  NENHUMA TRANSAÇÃO ENCONTRADA NO PERÍODO!");
            $this->info("Verifique se há faturas e despesas com status 'paid' no mês atual.");
        }
    }
}

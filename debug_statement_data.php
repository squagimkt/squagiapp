<?php

/**
 * Debug Financial Statement - Verificar dados no período
 */

use App\Models\Invoice;
use App\Models\Expense;
use Carbon\Carbon;

// Período padrão: mês atual
$startDate = now()->startOfMonth();
$endDate = now()->endOfMonth();

echo "\n=== DEBUG FINANCIAL STATEMENT ===\n";
echo "Período: " . $startDate->format('Y-m-d') . " a " . $endDate->format('Y-m-d') . "\n\n";

// Simular usuário autenticado
$user = \App\Models\User::first();
if (!$user) {
    echo "❌ Nenhum usuário encontrado\n";
    die;
}

echo "👤 Usuário: " . $user->email . "\n";
echo "🏢 Company ID: " . $user->company_id . "\n\n";

if (!$user->company_id) {
    echo "⚠️  Usuário sem company_id associada\n";
    die;
}

// Buscar invoices pagas
$paidInvoices = Invoice::where('company_id', $user->company_id)
    ->where('status', 'paid')
    ->whereBetween('date', [$startDate, $endDate])
    ->get();

echo "📊 FATURAS PAGAS\n";
echo "Total: " . $paidInvoices->count() . "\n";
if ($paidInvoices->count() > 0) {
    foreach ($paidInvoices->take(3) as $inv) {
        echo "  - ID: {$inv->id}, Data: {$inv->date}, Valor: {$inv->value}, Status: {$inv->status}\n";
    }
    if ($paidInvoices->count() > 3) {
        echo "  ... e mais " . ($paidInvoices->count() - 3) . "\n";
    }
}

// Buscar despesas pagas
$paidExpenses = Expense::where('company_id', $user->company_id)
    ->where('status', 'paid')
    ->whereBetween('payment_limit_date', [$startDate, $endDate])
    ->with('payments')
    ->get();

echo "\n💰 DESPESAS PAGAS\n";
echo "Total: " . $paidExpenses->count() . "\n";
if ($paidExpenses->count() > 0) {
    foreach ($paidExpenses->take(3) as $exp) {
        echo "  - ID: {$exp->id}, Descrição: {$exp->comment}, Valor: {$exp->value}, Payments: " . $exp->payments->count() . "\n";
    }
    if ($paidExpenses->count() > 3) {
        echo "  ... e mais " . ($paidExpenses->count() - 3) . "\n";
    }
}

echo "\n✅ Total de transações: " . ($paidInvoices->count() + $paidExpenses->count()) . "\n";

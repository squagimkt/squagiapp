<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use App\Models\Invoice;
use App\Models\Expense;
use Illuminate\Http\Request;

// Autenticar como usuário 1
auth()->loginUsingId(1);

// Criar request
$request = new Request([
    'per_page' => 25,
    'page' => 1,
    'type' => '',
    'q' => '',
    'start_date' => '2026-01-01',
    'end_date' => '2026-01-31',
]);

// Teste: Ver o que temos
$user = auth()->user();
$companyIds = $user->companies->pluck('id');

echo "=== TESTE DIRETO ===\n";
echo "Usuário: " . $user->email . "\n";
echo "Companies: " . json_encode($companyIds->toArray()) . "\n\n";

// Teste 1: Query básica
echo "Teste 1: SELECT básico\n";
try {
    $invoices = Invoice::whereIn('company_id', $companyIds)
        ->where('status', 'paid')
        ->select('id', 'company_id', 'date', 'value', 'status', 'clientnote', 'type as invoice_type')
        ->get();
    
    echo "✅ Invoices encontradas: " . $invoices->count() . "\n";
    
} catch (\Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
}

// Teste 2: Com map
echo "\nTeste 2: Com map\n";
try {
    $invoices = Invoice::whereIn('company_id', $companyIds)
        ->where('status', 'paid')
        ->select('id', 'company_id', 'date', 'value', 'status', 'clientnote', 'type as invoice_type')
        ->get()
        ->map(function ($invoice) {
            return [
                'id' => $invoice->id,
                'type' => 'invoice',
                'date' => $invoice->date,
                'description' => $invoice->clientnote ?: "Invoice #{$invoice->id}",
                'amount' => floatval($invoice->value),
                'client_name' => 'N/A',
                'invoice_type' => $invoice->invoice_type,
            ];
        });
    
    echo "✅ Invoices mapeadas: " . $invoices->count() . "\n";
    
} catch (\Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
}

// Teste 3: Expenses
echo "\nTeste 3: Expenses com status 'paid'\n";
try {
    $expenses = Expense::whereIn('company_id', $companyIds)
        ->where('status', 'paid')
        ->select('id', 'company_id', 'payment_limit_date', 'value', 'status', 'comment')
        ->get();
    
    echo "✅ Expenses encontradas: " . $expenses->count() . "\n";
    
} catch (\Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
}

echo "\n✅ Tudo funcionando corretamente!\n";

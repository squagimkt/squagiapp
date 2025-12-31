<?php
/**
 * Script para testar os filtros de período da página de relatórios
 * Testa: Hoje, Esta Semana, Este Mês, Este Ano, Últimos 30 dias, Personalizado
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../bootstrap/app.php';

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Expense;
use App\Models\Lead;

// Definir o usuário autenticado para teste
auth()->loginUsingId(1); // Substitua por um ID de usuário válido

$company = auth()->user()->company;
$companyId = $company?->id;

echo "=== Teste de Filtros de Período para Relatórios ===\n";
echo "Data atual: " . now()->format('d/m/Y H:i:s') . "\n";
echo "Empresa: " . ($company?->name ?? 'Admin do Sistema') . "\n";
echo "Company ID: " . ($companyId ?? 'null (sistema)') . "\n\n";

// Teste 1: Hoje
echo "TESTE 1: HOJE\n";
$start = now()->startOfDay();
$end = now()->endOfDay();
echo "Período: " . $start->format('d/m/Y') . " a " . $end->format('d/m/Y') . "\n";

$payments = InvoicePayment::where('payer_company_id', $companyId)
    ->whereBetween('date', [$start, $end])
    ->count();
    
$expenses = Expense::where('company_id', $companyId)
    ->whereBetween('created_at', [$start, $end])
    ->count();

echo "Pagamentos encontrados: $payments\n";
echo "Despesas encontradas: $expenses\n\n";

// Teste 2: Esta Semana
echo "TESTE 2: ESTA SEMANA\n";
$start = now()->startOfWeek();
$end = now()->endOfWeek();
echo "Período: " . $start->format('d/m/Y') . " a " . $end->format('d/m/Y') . "\n";

$payments = InvoicePayment::where('payer_company_id', $companyId)
    ->whereBetween('date', [$start, $end])
    ->count();
    
$expenses = Expense::where('company_id', $companyId)
    ->whereBetween('created_at', [$start, $end])
    ->count();

echo "Pagamentos encontrados: $payments\n";
echo "Despesas encontradas: $expenses\n\n";

// Teste 3: Este Mês
echo "TESTE 3: ESTE MÊS\n";
$start = now()->startOfMonth();
$end = now()->endOfMonth();
echo "Período: " . $start->format('d/m/Y') . " a " . $end->format('d/m/Y') . "\n";

$payments = InvoicePayment::where('payer_company_id', $companyId)
    ->whereBetween('date', [$start, $end])
    ->count();
    
$expenses = Expense::where('company_id', $companyId)
    ->whereBetween('created_at', [$start, $end])
    ->count();

echo "Pagamentos encontrados: $payments\n";
echo "Despesas encontradas: $expenses\n\n";

// Teste 4: Este Ano
echo "TESTE 4: ESTE ANO\n";
$start = now()->startOfYear();
$end = now()->endOfYear();
echo "Período: " . $start->format('d/m/Y') . " a " . $end->format('d/m/Y') . "\n";

$payments = InvoicePayment::where('payer_company_id', $companyId)
    ->whereBetween('date', [$start, $end])
    ->count();
    
$expenses = Expense::where('company_id', $companyId)
    ->whereBetween('created_at', [$start, $end])
    ->count();

echo "Pagamentos encontrados: $payments\n";
echo "Despesas encontradas: $expenses\n\n";

// Teste 5: Últimos 30 dias
echo "TESTE 5: ÚLTIMOS 30 DIAS\n";
$start = now()->subDays(30)->startOfDay();
$end = now()->endOfDay();
echo "Período: " . $start->format('d/m/Y') . " a " . $end->format('d/m/Y') . "\n";

$payments = InvoicePayment::where('payer_company_id', $companyId)
    ->whereBetween('date', [$start, $end])
    ->count();
    
$expenses = Expense::where('company_id', $companyId)
    ->whereBetween('created_at', [$start, $end])
    ->count();

echo "Pagamentos encontrados: $payments\n";
echo "Despesas encontradas: $expenses\n\n";

// Teste 6: Intervalo personalizado
echo "TESTE 6: INTERVALO PERSONALIZADO (últimos 90 dias)\n";
$start = now()->subDays(90)->startOfDay();
$end = now()->endOfDay();
echo "Período: " . $start->format('d/m/Y') . " a " . $end->format('d/m/Y') . "\n";

$payments = InvoicePayment::where('payer_company_id', $companyId)
    ->whereBetween('date', [$start, $end])
    ->count();
    
$expenses = Expense::where('company_id', $companyId)
    ->whereBetween('created_at', [$start, $end])
    ->count();

echo "Pagamentos encontrados: $payments\n";
echo "Despesas encontradas: $expenses\n\n";

echo "=== Testes Concluídos ===\n";

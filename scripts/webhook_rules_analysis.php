#!/usr/bin/env php
<?php

$basePath = __DIR__ . '/..';

// Load autoloader
require $basePath . '/vendor/autoload.php';

// Create application instance
$app = require $basePath . '/bootstrap/app.php';

// Get the kernel
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

// Bootstrap the application
$kernel->bootstrap();

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

$today = Carbon::now();
$sevenDaysLater = $today->clone()->addDays(7)->endOfDay();

echo "\n╔════════════════════════════════════════════════════════════════╗\n";
echo "║  ANÁLISE DAS REGRAS DO WEBHOOK (10:00 da manhã)               ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n\n";

echo "📅 Data/Hora atual: " . $today->format('d/m/Y H:i:s') . "\n";
echo "📅 Limite de 7 dias: " . $sevenDaysLater->format('d/m/Y H:i:s') . "\n\n";

// ============================================================
// FATURAS VENCENDO
// ============================================================

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "💰 FATURAS QUE SERÃO ENVIADAS:\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

$invoices = DB::table('invoices')
    ->where('duedate', '<=', $sevenDaysLater)
    ->where('status', '!=', 'Pago')
    ->orderBy('duedate')
    ->get(['id', 'invoice_number', 'duedate', 'total', 'status', 'company_id']);

if ($invoices->count() > 0) {
    echo "✅ Total de " . $invoices->count() . " fatura(s) será(ão) enviada(s):\n\n";
    
    foreach ($invoices as $invoice) {
        $dueDate = Carbon::parse($invoice->duedate);
        $daysFromNow = $today->diffInDays($dueDate);
        
        if ($dueDate < $today) {
            $status = "⛔ VENCIDA há " . abs($daysFromNow) . " dias";
        } else {
            $status = "⏳ Vence em " . $daysFromNow . " dias";
        }
        
        echo "  Fatura #{$invoice->invoice_number}\n";
        echo "    📅 Data vencimento: " . $dueDate->format('d/m/Y') . " - {$status}\n";
        echo "    💵 Valor: R$ " . number_format($invoice->total, 2, ',', '.') . "\n";
        echo "    📊 Status: {$invoice->status}\n";
        echo "\n";
    }
    
    $totalAmount = $invoices->sum('total');
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "💫 Total a enviar: R$ " . number_format($totalAmount, 2, ',', '.') . "\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
} else {
    echo "✅ Nenhuma fatura para enviar no webhook de hoje!\n\n";
}

// ============================================================
// FATURAS QUE NÃO SERÃO ENVIADAS
// ============================================================

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "❌ FATURAS QUE NÃO SERÃO ENVIADAS:\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

echo "🔹 Motivos de exclusão:\n";
echo "   1. Status = 'Pago' (faturas já pagas)\n";
echo "   2. Vencimento > 7 dias no futuro\n\n";

// Faturas pagas
$paidInvoices = DB::table('invoices')
    ->where('status', 'Pago')
    ->limit(5)
    ->get(['invoice_number', 'total', 'status']);

$totalPaid = DB::table('invoices')
    ->where('status', 'Pago')
    ->count();

if ($totalPaid > 0) {
    echo "💚 Faturas PAGAS (excluídas): {$totalPaid} total\n";
    foreach ($paidInvoices as $inv) {
        echo "   - Fatura #{$inv->invoice_number} - R$ " . number_format($inv->total, 2, ',', '.') . " (Status: {$inv->status})\n";
    }
    echo "\n";
}

// Faturas futuras (>7 dias)
$futureInvoices = DB::table('invoices')
    ->where('duedate', '>', $sevenDaysLater)
    ->where('status', '!=', 'Pago')
    ->limit(5)
    ->get(['invoice_number', 'duedate', 'status']);

$totalFuture = DB::table('invoices')
    ->where('duedate', '>', $sevenDaysLater)
    ->where('status', '!=', 'Pago')
    ->count();

if ($totalFuture > 0) {
    echo "📅 Faturas FUTURAS (> 7 dias, excluídas): {$totalFuture} total\n";
    foreach ($futureInvoices as $inv) {
        $dueDate = Carbon::parse($inv->duedate);
        $daysFromNow = $today->diffInDays($dueDate);
        echo "   - Fatura #{$inv->invoice_number} - Vence em {$daysFromNow} dias\n";
    }
    echo "\n";
}

// ============================================================
// ORÇAMENTOS EXPIRANDO
// ============================================================

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "📄 ORÇAMENTOS QUE SERÃO ENVIADOS:\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

$todayStart = $today->clone()->startOfDay();

$estimates = DB::table('estimates')
    ->whereBetween('duedate', [$todayStart, $sevenDaysLater])
    ->whereIn('status', ['pending', 'accepted'])
    ->orderBy('duedate')
    ->get(['id', 'estimate_number', 'duedate', 'total', 'status']);

if ($estimates->count() > 0) {
    echo "✅ Total de " . $estimates->count() . " orçamento(s) será(ão) enviado(s):\n\n";
    
    foreach ($estimates as $est) {
        $dueDate = Carbon::parse($est->duedate);
        $daysFromNow = $today->diffInDays($dueDate);
        
        echo "  Orçamento #{$est->estimate_number}\n";
        echo "    📅 Data expiração: " . $dueDate->format('d/m/Y') . " - Expira em {$daysFromNow} dias\n";
        echo "    💵 Valor: R$ " . number_format($est->total, 2, ',', '.') . "\n";
        echo "    📊 Status: {$est->status}\n";
        echo "\n";
    }
    
    $totalAmount = $estimates->sum('total');
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "💫 Total a enviar: R$ " . number_format($totalAmount, 2, ',', '.') . "\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
} else {
    echo "✅ Nenhum orçamento para enviar no webhook de hoje!\n\n";
}

// ============================================================
// RESUMO DAS REGRAS
// ============================================================

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "📌 RESUMO DAS REGRAS DO WEBHOOK:\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

echo "🔷 FATURAS (Invoices):\n";
echo "   ✅ Envia: Faturas vencidas + faturas vencendo em 7 dias\n";
echo "   ✅ Condição: status ≠ 'Pago'\n";
echo "   ❌ Exclui: Faturas pagas e futuras (> 7 dias)\n\n";

echo "🔷 ORÇAMENTOS (Estimates):\n";
echo "   ✅ Envia: Orçamentos expirando hoje até 7 dias\n";
echo "   ✅ Condição: status = 'pending' OU 'accepted'\n";
echo "   ❌ Exclui: Orçamentos expirados, rejeitados ou muito futuro\n\n";

echo "⏰ HORÁRIO:\n";
echo "   ✅ Executa: Diariamente às 10:00 da manhã\n";
echo "   ✅ Tipo: Requisição BATCH (todos os itens em uma única chamada)\n\n";

echo "╚════════════════════════════════════════════════════════════════╝\n\n";

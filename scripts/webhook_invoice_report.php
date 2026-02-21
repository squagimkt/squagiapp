<?php
/**
 * Script para consultar TODAS as faturas enviadas via webhook
 */

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

echo "\n╔════════════════════════════════════════════════════════════════╗\n";
echo "║  INFORMAÇÕES DE FATURAS E PAGAMENTOS VIA WEBHOOK             ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n\n";

// 1. ATIVIDADES DE WEBHOOK
echo "📊 ATIVIDADES DE WEBHOOK NO SISTEMA\n";
echo "─────────────────────────────────────────────────────────────\n\n";

$webhookActivities = DB::table('activity_logs')
    ->where('user_type', 'webhook')
    ->orderByDesc('created_at')
    ->limit(20)
    ->get();

if ($webhookActivities->isEmpty()) {
    echo "❌ Nenhuma atividade de webhook encontrada.\n\n";
} else {
    echo "✅ Total de atividades de webhook (últimas 20):\n\n";
    
    foreach ($webhookActivities as $activity) {
        $time = (new \DateTime($activity->created_at))->format('d/m/Y H:i:s');
        $hour = (new \DateTime($activity->created_at))->format('H');
        
        $hourIndicator = ($hour == '10') ? '🔴 ÀS 10:00' : "   ({$hour}:00)";
        
        echo "  └─ {$time} {$hourIndicator}\n";
        echo "     Ação: {$activity->action}\n";
        
        if ($activity->description) {
            echo "     Descrição: {$activity->description}\n";
        }
        echo "\n";
    }
}

// 2. PAGAMENTOS COM WEBHOOK ENVIADO
echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
echo "💰 PAGAMENTOS COM WEBHOOK ENVIADO\n";
echo "─────────────────────────────────────────────────────────────\n\n";

$paymentWebhooks = DB::table('invoice_payments')
    ->where('webhook_sent', true)
    ->whereNotNull('webhook_sent_at')
    ->orderByDesc('webhook_sent_at')
    ->limit(20)
    ->get();

if ($paymentWebhooks->isEmpty()) {
    echo "❌ Nenhum pagamento com webhook enviado encontrado.\n\n";
} else {
    echo "✅ Total de pagamentos com webhook enviado (últimos 20):\n\n";
    
    foreach ($paymentWebhooks as $payment) {
        $webhookTime = (new \DateTime($payment->webhook_sent_at))->format('d/m/Y H:i:s');
        $hour = (new \DateTime($payment->webhook_sent_at))->format('H');
        $minute = (new \DateTime($payment->webhook_sent_at))->format('i');
        
        $hourIndicator = ($hour == '10') ? '🔴 ÀS 10:00' : "   ({$hour}:{$minute})";
        
        echo "  └─ {$webhookTime} {$hourIndicator}\n";
        echo "     Pagamento ID: {$payment->id} | Fatura ID: {$payment->invoice_id}\n";
        echo "     Valor: R$ " . number_format($payment->value, 2, ',', '.') . "\n";
        echo "     Método: {$payment->paymentmethod}\n";
        echo "\n";
    }
}

// 3. RESUMO POR HORA DO DIA
echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
echo "📈 RESUMO DE WEBHOOKS POR HORA DO DIA\n";
echo "─────────────────────────────────────────────────────────────\n\n";

$hourSummary = DB::table('invoice_payments')
    ->selectRaw('HOUR(webhook_sent_at) as hour, COUNT(*) as total, SUM(value) as total_value')
    ->where('webhook_sent', true)
    ->whereNotNull('webhook_sent_at')
    ->groupBy('hour')
    ->orderBy('hour')
    ->get();

if ($hourSummary->isEmpty()) {
    echo "Nenhum dado encontrado.\n";
} else {
    foreach ($hourSummary as $row) {
        $indicator = ($row->hour == 10) ? '🔴' : '🔵';
        $formattedHour = str_pad($row->hour, 2, '0', STR_PAD_LEFT);
        echo "{$indicator} {$formattedHour}:00 - {$row->total} pagamentos | Total: R$ " . number_format($row->total_value, 2, ',', '.') . "\n";
    }
}

// 4. INFORMAÇÃO DO AGENDAMENTO
echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
echo "⏰ INFORMAÇÃO DO AGENDAMENTO DO WEBHOOK\n";
echo "─────────────────────────────────────────────────────────────\n\n";

echo "✅ O sistema possui um webhook agendado (webhook:send-expiring-invoices)\n";
echo "   que é executado diariamente às 10:00 da manhã.\n\n";

echo "Este webhook:\n";
echo "  • Verifica faturas próximas de vencer\n";
echo "  • Envia notificações para as empresas\n";
echo "  • Registra a atividade na tabela activity_logs\n";
echo "  • Marca os pagamentos com webhook_sent = true\n\n";

// 5. FATURAS PRÓXIMAS DE VENCER
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
echo "⚠️  FATURAS PRÓXIMAS DE VENCER (Serão enviadas pelo webhook)\n";
echo "─────────────────────────────────────────────────────────────\n\n";

$today = date('Y-m-d');
$in7Days = date('Y-m-d', strtotime('+7 days'));

$expiringInvoices = DB::table('invoices')
    ->whereRaw("due_date BETWEEN '{$today}' AND '{$in7Days}'")
    ->where('status', '!=', 'paid')
    ->orderBy('due_date')
    ->limit(10)
    ->get();

if ($expiringInvoices->isEmpty()) {
    echo "✅ Nenhuma fatura próxima de vencer.\n";
} else {
    echo "⚠️  Total: {$expiringInvoices->count()} faturas próximas de vencer\n\n";
    
    foreach ($expiringInvoices as $invoice) {
        $daysUntil = round((strtotime($invoice->due_date) - time()) / 86400);
        $daysText = $daysUntil <= 0 ? "🔴 VENCIDA" : "⏳ Em {$daysUntil} dias";
        
        echo "  • Invoice #{$invoice->id}\n";
        echo "    Data de Vencimento: " . (new \DateTime($invoice->due_date))->format('d/m/Y') . " {$daysText}\n";
        echo "    Valor: R$ " . number_format($invoice->total, 2, ',', '.') . "\n";
        echo "\n";
    }
}

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

?>

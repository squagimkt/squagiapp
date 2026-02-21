<?php
/**
 * Script para consultar faturas enviadas via webhook às 10:00 da manhã
 */

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Invoice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

echo "\n=== FATURAS ENVIADAS VIA WEBHOOK ÀS 10:00 DA MANHÃ ===\n\n";

// Primeiro, verificar quais colunas existem na tabela invoices
echo "Consultando estrutura das tabelas...\n\n";

// Consultar ActivityLog que registra envios de webhook
$webhookActivities = \App\Models\ActivityLog::query()
    ->where('user_type', 'webhook')
    ->whereRaw('HOUR(created_at) = 10')
    ->orderByDesc('created_at')
    ->get();

if ($webhookActivities->isEmpty()) {
    echo "❌ Nenhuma atividade de webhook encontrada às 10:00 da manhã.\n\n";
} else {
    echo "✅ Total de atividades de webhook às 10:00: " . $webhookActivities->count() . "\n\n";
    
    echo "=== ÚLTIMAS ATIVIDADES DE WEBHOOK ÀS 10:00 AM ===\n\n";
    
    $grouped = $webhookActivities->groupBy(function ($log) {
        return $log->created_at->format('d/m/Y');
    });
    
    foreach ($grouped as $date => $activities) {
        echo "📅 Data: {$date}\n";
        echo "   Quantidade de envios: " . $activities->count() . "\n";
        
        foreach ($activities->take(5) as $activity) {
            echo "   └─ {$activity->created_at->format('H:i:s')} - {$activity->action}\n";
            
            // Extrair informações do webhook
            if ($activity->meta) {
                $meta = json_decode($activity->meta, true);
                if (isset($meta['event'])) {
                    echo "      Event: {$meta['event']}\n";
                }
                if (isset($meta['count'])) {
                    echo "      Faturas enviadas: {$meta['count']}\n";
                }
            }
        }
        echo "\n";
    }
}

// Agora vamos buscar InvoicePayments que tem webhook_sent
echo "\n=== PAGAMENTOS ENVIADOS VIA WEBHOOK ÀS 10:00 ===\n\n";

$paymentWebhooks = DB::table('invoice_payments')
    ->whereNotNull('webhook_sent_at')
    ->where('webhook_sent', true)
    ->whereRaw('HOUR(webhook_sent_at) = 10')
    ->orderByDesc('webhook_sent_at')
    ->get();

if ($paymentWebhooks->isEmpty()) {
    echo "❌ Nenhum pagamento encontrado com webhook enviado às 10:00.\n\n";
} else {
    echo "✅ Total de pagamentos: " . $paymentWebhooks->count() . "\n\n";
    
    foreach ($paymentWebhooks as $payment) {
        echo "─────────────────────────────────────────────────────\n";
        echo "ID Pagamento: {$payment->id}\n";
        echo "ID Fatura: {$payment->invoice_id}\n";
        echo "Valor: R$ " . number_format($payment->value, 2, ',', '.') . "\n";
        echo "Método: {$payment->paymentmethod}\n";
        echo "Data do Pagamento: " . (new \DateTime($payment->date))->format('d/m/Y H:i:s') . "\n";
        echo "Webhook enviado em: " . (new \DateTime($payment->webhook_sent_at))->format('d/m/Y H:i:s') . "\n";
        echo "─────────────────────────────────────────────────────\n\n";
    }
    
    // Resumo por dia
    echo "\n=== RESUMO POR DIA ===\n\n";
    
    $byDate = collect($paymentWebhooks)->groupBy(function ($payment) {
        return (new \DateTime($payment->webhook_sent_at))->format('d/m/Y');
    });
    
    foreach ($byDate as $date => $payments) {
        $totalValue = collect($payments)->sum('value');
        echo "📅 {$date}: " . count($payments) . " pagamentos - Total: R$ " . number_format($totalValue, 2, ',', '.') . "\n";
    }
}

echo "\n";
?>

<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== VERIFICANDO ACTIVITY LOGS PARA INVOICES E ESTIMATES ===\n\n";

// Check for invoice logs
$invoiceLogs = DB::table('activity_logs')
    ->where('category', 'invoice')
    ->select('id', 'category', 'action', 'model_id', 'lead_id', 'description', 'created_at', 'user_name')
    ->orderBy('created_at', 'desc')
    ->limit(10)
    ->get();

echo "📄 FATURAS (Invoices) - Últimos 10 registros:\n";
echo "Total encontrado: " . DB::table('activity_logs')->where('category', 'invoice')->count() . "\n\n";
if ($invoiceLogs->count() > 0) {
    foreach ($invoiceLogs as $log) {
        echo "  ID: {$log->id}\n";
        echo "  Model ID: {$log->model_id}\n";
        echo "  Lead ID: " . ($log->lead_id ? $log->lead_id : 'NULL ⚠️') . "\n";
        echo "  Ação: {$log->action}\n";
        echo "  Descrição: {$log->description}\n";
        echo "  User: {$log->user_name}\n";
        echo "  Data: {$log->created_at}\n";
        echo "  ---\n";
    }
} else {
    echo "  ❌ Nenhum registro encontrado para invoices\n";
}

echo "\n";

// Check for estimate logs
$estimateLogs = DB::table('activity_logs')
    ->where('category', 'estimate')
    ->select('id', 'category', 'action', 'model_id', 'lead_id', 'description', 'created_at', 'user_name')
    ->orderBy('created_at', 'desc')
    ->limit(10)
    ->get();

echo "📊 ORÇAMENTOS (Estimates) - Últimos 10 registros:\n";
echo "Total encontrado: " . DB::table('activity_logs')->where('category', 'estimate')->count() . "\n\n";
if ($estimateLogs->count() > 0) {
    foreach ($estimateLogs as $log) {
        echo "  ID: {$log->id}\n";
        echo "  Model ID: {$log->model_id}\n";
        echo "  Lead ID: " . ($log->lead_id ? $log->lead_id : 'NULL ⚠️') . "\n";
        echo "  Ação: {$log->action}\n";
        echo "  Descrição: {$log->description}\n";
        echo "  User: {$log->user_name}\n";
        echo "  Data: {$log->created_at}\n";
        echo "  ---\n";
    }
} else {
    echo "  ❌ Nenhum registro encontrado para estimates\n";
}

echo "\n=== RESUMO ===\n";
echo "Total de Activity Logs: " . DB::table('activity_logs')->count() . "\n";
echo "Invoices: " . DB::table('activity_logs')->where('category', 'invoice')->count() . "\n";
echo "Estimates: " . DB::table('activity_logs')->where('category', 'estimate')->count() . "\n";
echo "Notes: " . DB::table('activity_logs')->where('category', 'note')->count() . "\n";
echo "Reminders: " . DB::table('activity_logs')->where('category', 'reminder')->count() . "\n";
echo "Leads: " . DB::table('activity_logs')->where('category', 'lead')->count() . "\n";
echo "Companies: " . DB::table('activity_logs')->where('category', 'company')->count() . "\n";

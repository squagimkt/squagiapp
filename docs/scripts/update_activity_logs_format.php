<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== Atualizando Activity Logs para Novo Formato ===\n\n";

// Função para traduzir status
function translateStatus($status) {
    $statuses = [
        'pending' => 'Pendente',
        'pendente' => 'Pendente',
        'sent' => 'Enviado',
        'enviado' => 'Enviado',
        'accepted' => 'Aceito',
        'aceito' => 'Aceito',
        'rejected' => 'Rejeitado',
        'rejeitado' => 'Rejeitado',
        'expired' => 'Expirado',
        'expirado' => 'Expirado',
        'invoiced' => 'Faturado',
        'faturado' => 'Faturado',
        'open' => 'Aberta',
        'aberta' => 'Aberta',
        'paid' => 'Paga',
        'paga' => 'Paga',
        'partial' => 'Parcial',
        'parcial' => 'Parcial',
        'overdue' => 'Vencida',
        'vencida' => 'Vencida',
        'cancelled' => 'Cancelada',
        'cancelada' => 'Cancelada',
    ];

    return $statuses[strtolower($status ?? 'pendente')] ?? ucfirst($status ?? 'Pendente');
}

// Atualizar ESTIMATES
$estimateLogs = DB::table('activity_logs')
    ->where('category', 'estimate')
    ->get();

echo "Processando " . count($estimateLogs) . " logs de ESTIMATIVAS\n";

foreach ($estimateLogs as $log) {
    $estimate = DB::table('estimates')
        ->where('id', $log->model_id)
        ->select('id', 'status', 'duedate', 'total')
        ->first();

    if ($estimate) {
        $status = translateStatus($estimate->status);
        $duedate = $estimate->duedate
            ? \Carbon\Carbon::parse($estimate->duedate)->format('d/m/Y')
            : '-';
        $value = $estimate->total
            ? 'R$ ' . number_format($estimate->total, 2, ',', '.')
            : '-';

        $newDescription = "ORC-{$estimate->id}\nStatus: {$status}\nVencimento: {$duedate}\nValor: {$value}";

        DB::table('activity_logs')
            ->where('id', $log->id)
            ->update(['description' => $newDescription]);

        echo "  ✓ ORC-{$estimate->id} atualizado\n";
    }
}

echo "\n";

// Atualizar INVOICES
$invoiceLogs = DB::table('activity_logs')
    ->where('category', 'invoice')
    ->get();

echo "Processando " . count($invoiceLogs) . " logs de FATURAS\n";

foreach ($invoiceLogs as $log) {
    $invoice = DB::table('invoices')
        ->where('id', $log->model_id)
        ->select('id', 'status', 'duedate', 'value')
        ->first();

    if ($invoice) {
        $status = translateStatus($invoice->status);
        $duedate = $invoice->duedate
            ? \Carbon\Carbon::parse($invoice->duedate)->format('d/m/Y')
            : '-';
        $value = $invoice->value
            ? 'R$ ' . number_format($invoice->value, 2, ',', '.')
            : '-';

        $newDescription = "#{$invoice->id}\nStatus: {$status}\nVencimento: {$duedate}\nValor: {$value}";

        DB::table('activity_logs')
            ->where('id', $log->id)
            ->update(['description' => $newDescription]);

        echo "  ✓ #{$invoice->id} atualizado\n";
    }
}

echo "\n=== Atualização Concluída! ===\n";

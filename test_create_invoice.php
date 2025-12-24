<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$kernel->handle(\Illuminate\Http\Request::capture());

echo "\n=== TESTE: CRIAR INVOICE E MONITORAR WEBHOOK ===\n\n";

// 1. Pegar primeira company (para ter um cliente)
$company = \App\Models\Company::first();
if (!$company) {
    echo "❌ Nenhuma empresa encontrada. Crie uma empresa primeiro.\n";
    exit;
}

echo "Usando empresa: {$company->name} (ID: {$company->id})\n\n";

// 2. Contar logs antes
$logsBefore = \App\Models\WebhookLog::count();
echo "Logs de webhook ANTES: {$logsBefore}\n";

// 3. Criar invoice
echo "\nCriando invoice...\n";
try {
    $invoice = \App\Models\Invoice::create([
        'type' => 'Avulso',
        'company_id' => $company->id,
        'hash' => bin2hex(random_bytes(12)),
        'date' => now(),
        'duedate' => now()->addDays(7),
        'subtotal' => 1000,
        'total_tax' => 0,
        'total' => 1000,
        'status' => 'pending',
    ]);
    
    echo "✅ Invoice criada: ID {$invoice->id}\n";
} catch (\Exception $e) {
    echo "❌ Erro ao criar: {$e->getMessage()}\n";
    exit;
}

// 4. Contar logs depois
sleep(1); // Aguardar 1 segundo
$logsAfter = \App\Models\WebhookLog::count();
$newLogs = $logsAfter - $logsBefore;

echo "\nLogs de webhook DEPOIS: {$logsAfter}\n";
echo "Novos logs: {$newLogs}\n";

// 5. Mostrar novo log se houver
if ($newLogs > 0) {
    echo "\n✅ WEBHOOK FOI DISPARADO!\n";
    $newestLog = \App\Models\WebhookLog::orderBy('created_at', 'desc')->first();
    echo "\nÚltimo log:\n";
    echo "  Evento: {$newestLog->event}\n";
    echo "  Status: {$newestLog->status}\n";
    echo "  HTTP Code: {$newestLog->http_code}\n";
    
    if ($newestLog->error) {
        echo "  Erro: {$newestLog->error}\n";
    }
    
    if ($newestLog->response) {
        echo "  Resposta: " . json_encode($newestLog->response) . "\n";
    }
} else {
    echo "\n❌ WEBHOOK NÃO FOI DISPARADO!\n";
    echo "   Isso significa que o evento não foi acionado.\n";
    echo "   Possível causa: Bootstrap não carregou os listeners\n";
}

echo "\n";

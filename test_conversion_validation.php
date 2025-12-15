<?php
/**
 * Teste: Verificar por que a conversão está falhando
 */

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Lead;
use App\Models\Invoice;
use App\Services\ConvertLeadToCustomerService;

echo "=== Diagnóstico: Por que a conversão falhou? ===\n\n";

// Encontrar fatura com lead não-convertido
$invoice = Invoice::where('lead_id', '!=', null)
    ->where('company_id', null)
    ->first();

if (!$invoice) {
    echo "❌ Nenhuma fatura com lead não-convertido\n";
    exit(1);
}

$lead = Lead::find($invoice->lead_id);
echo "Lead: ID {$lead->id}, Email: {$lead->email}\n";

// Validar
$service = new ConvertLeadToCustomerService();
$validation = $service->canConvert($lead);

echo "\nValidação:\n";
echo "  Can convert: " . ($validation['can_convert'] ? 'SIM' : 'NÃO') . "\n";
echo "  Reason: {$validation['reason']}\n";

if (!$validation['can_convert']) {
    echo "\n❌ Lead não pode ser convertido por: {$validation['reason']}\n";
    echo "\nPara converter este lead, você precisa:\n";
    
    if (strpos($validation['reason'], 'Email já está registrado') !== false) {
        echo "  1. Remover o usuário/empresa com este email\n";
        echo "  2. Ou usar um email diferente no lead\n";
        echo "  3. Ou criar um novo lead com dados diferentes\n";
    }
} else {
    echo "\n✅ Lead pode ser convertido!\n";
}

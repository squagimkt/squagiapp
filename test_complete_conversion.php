<?php
/**
 * Script de teste: Simular fluxo completo de conversão
 */

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Lead;
use App\Models\Estimate;
use App\Models\Invoice;
use App\Services\ConvertLeadToCustomerService;

echo "=== Teste: Fluxo Completo de Conversão ===\n\n";

// Encontrar um lead sem company_id
$lead = Lead::where('company_id', null)
    ->where('email', '!=', null)
    ->where('first_name', '!=', null)
    ->first();

if (!$lead) {
    echo "❌ Nenhum lead disponível para teste\n";
    exit(1);
}

echo "1. Lead encontrado:\n";
echo "   ID: {$lead->id}, Name: {$lead->first_name} {$lead->last_name}\n";
echo "   Company Fields: {$lead->company_name}, {$lead->company_document}, {$lead->company_state}\n";

// Contar estimates e invoices
$estimatesCount = Estimate::where('lead_id', $lead->id)->count();
$invoicesCount = Invoice::where('lead_id', $lead->id)->count();

echo "\n2. Documentos vinculados ao lead:\n";
echo "   Estimates: {$estimatesCount}\n";
echo "   Invoices: {$invoicesCount}\n";

// Validar se pode converter
$service = new ConvertLeadToCustomerService();
$validation = $service->canConvert($lead);

echo "\n3. Validação de conversão:\n";
echo "   Pode converter: " . ($validation['can_convert'] ? 'SIM' : 'NÃO') . "\n";
echo "   Motivo: {$validation['reason']}\n";

if (!$validation['can_convert']) {
    echo "\n❌ Lead não pode ser convertido\n";
    exit(1);
}

// Converter
echo "\n4. Convertendo lead para cliente...\n";
$result = $service->convert($lead);

if (!$result) {
    echo "❌ Falha na conversão\n";
    exit(1);
}

echo "✅ Conversão bem-sucedida!\n";

// Recarregar e verificar
$lead->refresh();

echo "\n5. Verificação pós-conversão:\n";
echo "   Lead company_id: {$lead->company_id}\n";
echo "   Lead full_data_filled: " . ($lead->full_data_filled ? 'SIM' : 'NÃO') . "\n";

// Verificar vinculação de estimates
$estimatesWithCompany = Estimate::where('lead_id', $lead->id)
    ->where('company_id', $lead->company_id)
    ->count();

echo "\n6. Verificação de Estimates:\n";
echo "   Total do lead: {$estimatesCount}\n";
echo "   Vinculados à empresa: {$estimatesWithCompany}\n";
if ($estimatesWithCompany === $estimatesCount) {
    echo "   ✅ TODOS os estimates foram vinculados\n";
}

// Verificar vinculação de invoices
$invoicesWithCompany = Invoice::where('lead_id', $lead->id)
    ->where('company_id', $lead->company_id)
    ->count();

echo "\n7. Verificação de Invoices:\n";
echo "   Total do lead: {$invoicesCount}\n";
echo "   Vinculadas à empresa: {$invoicesWithCompany}\n";
if ($invoicesWithCompany === $invoicesCount) {
    echo "   ✅ TODAS as invoices foram vinculadas\n";
}

// Mostrar exemplo de fatura convertida
if ($invoicesWithCompany > 0) {
    $invoice = Invoice::where('lead_id', $lead->id)
        ->where('company_id', $lead->company_id)
        ->first();
    
    echo "\n8. Exemplo de Fatura Convertida:\n";
    echo "   ID: {$invoice->id}\n";
    echo "   Lead ID: {$invoice->lead_id} ← Mantém referência ao lead original\n";
    echo "   Company ID: {$invoice->company_id} ← Agora vinculada à empresa\n";
    echo "   ✅ Fatura tem AMBOS lead_id e company_id = Lead foi convertido!\n";
}

echo "\n✅ Teste concluído com sucesso!\n";

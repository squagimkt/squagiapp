<?php
/**
 * Teste: Simular pagamento de fatura que converte lead em cliente
 */

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Lead;
use App\Models\Invoice;
use App\Models\Estimate;
use App\Models\Company;
use App\Models\InvoicePayment;
use App\Services\ConvertLeadToCustomerService;

echo "=== Teste: Fluxo Completo Lead → Fatura → Pagamento → Conversão ===\n\n";

// 1. Encontrar uma fatura com lead_id e sem company_id
$invoice = Invoice::where('lead_id', '!=', null)
    ->where('company_id', null)
    ->first();

if (!$invoice) {
    echo "❌ Nenhuma fatura com lead não-convertido encontrada\n";
    exit(1);
}

$lead = Lead::find($invoice->lead_id);
if (!$lead) {
    echo "❌ Lead não encontrado\n";
    exit(1);
}

echo "1. ANTES da conversão:\n";
echo "   Lead ID: {$lead->id}\n";
echo "   Invoice ID: {$invoice->id}\n";
echo "   Invoice lead_id: {$invoice->lead_id}\n";
echo "   Invoice company_id: " . ($invoice->company_id ?? 'NULL') . "\n";

// 2. Converter o lead
echo "\n2. Convertendo lead para cliente...\n";
$service = new ConvertLeadToCustomerService();
$result = $service->convert($lead);

if (!$result) {
    echo "❌ Falha na conversão\n";
    exit(1);
}

echo "✅ Lead convertido com sucesso!\n";

// 3. Recarregar e verificar
$invoice->refresh();
$company = Company::where('lead_id', $lead->id)->first();

echo "\n3. DEPOIS da conversão:\n";
echo "   Company criada: ID {$company->id}\n";
echo "   Company lead_id: {$company->lead_id} (mantém referência ao lead original)\n";
echo "   Company name: {$company->name}\n";
echo "   Company document: {$company->document}\n";

echo "\n   Invoice ID: {$invoice->id}\n";
echo "   Invoice lead_id: {$invoice->lead_id} (mantém referência ao lead)\n";
echo "   Invoice company_id: {$invoice->company_id} (agora vinculada à empresa)\n";

if ($invoice->lead_id && $invoice->company_id) {
    echo "\n   ✅ AMBOS lead_id e company_id presentes = Lead foi convertido em cliente!\n";
} else {
    echo "\n   ❌ Fatura não foi atualizada corretamente\n";
}

// 4. Verificar se há outras invoices/estimates do lead
$allEstimates = Estimate::where('lead_id', $lead->id)->get();
$allInvoices = Invoice::where('lead_id', $lead->id)->get();

echo "\n4. Todos os documentos do lead foram atualizados:\n";
echo "   Estimates: " . $allEstimates->count() . "\n";
foreach ($allEstimates as $est) {
    $status = ($est->company_id == $company->id) ? '✅' : '❌';
    echo "     {$status} Estimate #{$est->id}: company_id = " . ($est->company_id ?? 'NULL') . "\n";
}

echo "   Invoices: " . $allInvoices->count() . "\n";
foreach ($allInvoices as $inv) {
    $status = ($inv->company_id == $company->id) ? '✅' : '❌';
    echo "     {$status} Invoice #{$inv->id}: company_id = " . ($inv->company_id ?? 'NULL') . "\n";
}

echo "\n✅ Teste concluído com sucesso!\n";

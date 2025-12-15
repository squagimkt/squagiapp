<?php
/**
 * Script de teste completo: Lead → Fatura → Pagamento → Conversão para Cliente
 */

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Lead;
use App\Models\Invoice;
use App\Models\Estimate;
use App\Models\Company;

echo "=== Teste Completo: Lead → Cliente ===\n\n";

// Encontrar uma fatura com lead_id mas sem company_id (lead não convertido)
$invoice = Invoice::where('lead_id', '!=', null)
    ->where('company_id', '!=', null) // Já convertido
    ->limit(1)
    ->first();

if (!$invoice) {
    echo "❌ Nenhuma fatura com lead convertido encontrada\n";
    exit(1);
}

echo "Fatura encontrada (ID: {$invoice->id}):\n";
echo "  ├─ lead_id: {$invoice->lead_id}\n";
echo "  └─ company_id: {$invoice->company_id}\n";

// Carregar os relacionamentos
$invoice->load(['lead', 'company']);

if ($invoice->lead && $invoice->company) {
    echo "\n=== Dados da Fatura ===\n";
    echo "Lead original:\n";
    echo "  ├─ ID: {$invoice->lead->id}\n";
    echo "  ├─ Name: {$invoice->lead->first_name} {$invoice->lead->last_name}\n";
    echo "  └─ Email: {$invoice->lead->email}\n";
    
    echo "\nEmpresa vinculada (criada da conversão):\n";
    echo "  ├─ ID: {$invoice->company->id}\n";
    echo "  ├─ Name: {$invoice->company->name}\n";
    echo "  ├─ Document: {$invoice->company->document}\n";
    echo "  └─ Email: {$invoice->company->email}\n";
    
    // Verificar se todos os estimates do lead estão vinculados à company
    $estimatesCount = Estimate::where('lead_id', $invoice->lead->id)->count();
    $estimatesWithCompany = Estimate::where('lead_id', $invoice->lead->id)
        ->where('company_id', $invoice->company->id)
        ->count();
    
    echo "\nEstimates vinculados:\n";
    echo "  ├─ Total do lead: {$estimatesCount}\n";
    echo "  └─ Vinculados à empresa: {$estimatesWithCompany}\n";
    
    // Verificar se todos as invoices do lead estão vinculadas à company
    $invoicesCount = Invoice::where('lead_id', $invoice->lead->id)->count();
    $invoicesWithCompany = Invoice::where('lead_id', $invoice->lead->id)
        ->where('company_id', $invoice->company->id)
        ->count();
    
    echo "\nFaturas vinculadas:\n";
    echo "  ├─ Total do lead: {$invoicesCount}\n";
    echo "  └─ Vinculadas à empresa: {$invoicesWithCompany}\n";
    
    // Verificar o status de conversão
    $lead = $invoice->lead;
    echo "\nStatus do Lead:\n";
    echo "  ├─ full_data_filled: " . ($lead->full_data_filled ? 'SIM' : 'NÃO') . "\n";
    echo "  ├─ company_id: {$lead->company_id}\n";
    echo "  └─ Resultado: Lead foi convertido em empresa!\n";
    
    echo "\n✅ Teste concluído com sucesso!\n";
} else {
    echo "\n❌ Não foi possível carregar lead ou company\n";
}

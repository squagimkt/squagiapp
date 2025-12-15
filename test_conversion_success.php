<?php
/**
 * Teste: Fluxo completo de conversão com um lead que pode ser convertido
 */

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Lead;
use App\Models\Invoice;
use App\Models\Company;
use App\Services\ConvertLeadToCustomerService;

echo "=== Teste: Fluxo Completo de Conversão ===\n\n";

$service = new ConvertLeadToCustomerService();

// Encontrar um lead que pode ser convertido
$leads = Lead::where('email', '!=', null)
    ->where('first_name', '!=', null)
    ->get();

$convertibleLead = null;
foreach ($leads as $lead) {
    $validation = $service->canConvert($lead);
    if ($validation['can_convert']) {
        $convertibleLead = $lead;
        break;
    }
}

if (!$convertibleLead) {
    echo "❌ Nenhum lead elegível para conversão encontrado\n";
    echo "\nTodos os leads têm emails duplicados. Você precisa:\n";
    echo "  1. Criar um novo lead com email único\n";
    echo "  2. Ou modificar um lead existente com email diferente\n";
    exit(1);
}

echo "1. Lead elegível encontrado:\n";
echo "   ID: {$convertibleLead->id}\n";
echo "   Name: {$convertibleLead->first_name} {$convertibleLead->last_name}\n";
echo "   Email: {$convertibleLead->email}\n";
echo "   Company: {$convertibleLead->company_name}\n";
echo "   Document: {$convertibleLead->company_document}\n";

// Contar invoices do lead
$invoicesCount = Invoice::where('lead_id', $convertibleLead->id)->count();
$invoicesWithoutCompany = Invoice::where('lead_id', $convertibleLead->id)
    ->where('company_id', null)
    ->count();

echo "\n2. Documentos do lead:\n";
echo "   Total de invoices: {$invoicesCount}\n";
echo "   Invoices sem company: {$invoicesWithoutCompany}\n";

if ($invoicesCount === 0) {
    echo "\n⚠️  Este lead não tem faturas. Testando conversão mesmo assim...\n";
}

// Converter
echo "\n3. Convertendo lead...\n";
$result = $service->convert($convertibleLead);

if (!$result) {
    echo "❌ Falha na conversão\n";
    exit(1);
}

echo "✅ Conversão bem-sucedida!\n";

// Verificar company criada
$company = Company::where('lead_id', $convertibleLead->id)->first();

echo "\n4. Company criada:\n";
echo "   ID: {$company->id}\n";
echo "   Name: {$company->name}\n";
echo "   Document: {$company->document}\n";
echo "   lead_id: {$company->lead_id} (mantém referência ao lead)\n";

// Verificar invoices atualizadas
if ($invoicesCount > 0) {
    $updatedInvoices = Invoice::where('lead_id', $convertibleLead->id)
        ->where('company_id', $company->id)
        ->count();
    
    echo "\n5. Invoices atualizadas:\n";
    echo "   Antes: {$invoicesWithoutCompany} sem company_id\n";
    echo "   Depois: {$updatedInvoices} com company_id\n";
    
    if ($updatedInvoices === $invoicesCount) {
        echo "   ✅ TODAS as invoices foram atualizadas com company_id!\n";
    }
}

echo "\n✅ Teste concluído com sucesso!\n";

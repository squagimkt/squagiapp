<?php
/**
 * Script de teste para verificar o mapeamento de campos Lead → Company
 */

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Lead;
use App\Models\Company;

echo "=== Teste de Mapeamento Lead → Company ===\n\n";

// Encontrar um lead com dados completos
$lead = Lead::where('company_document', '!=', null)
    ->where('company_document', '!=', '')
    ->first();

if (!$lead) {
    echo "❌ Nenhum lead com company_document encontrado\n";
    $lead = Lead::first();
}

if (!$lead) {
    echo "❌ Nenhum lead encontrado no banco de dados\n";
    exit(1);
}

echo "Lead encontrado (ID: {$lead->id}):\n";
echo "  ├─ first_name: {$lead->first_name}\n";
echo "  ├─ last_name: {$lead->last_name}\n";
echo "  ├─ email: {$lead->email}\n";
echo "  ├─ whatsapp: {$lead->whatsapp}\n";
echo "  ├─ company_name: {$lead->company_name}\n";
echo "  ├─ company_document: {$lead->company_document}\n";
echo "  ├─ company_email: {$lead->company_email}\n";
echo "  ├─ company_phone: {$lead->company_phone}\n";
echo "  ├─ company_niche: {$lead->company_niche}\n";
echo "  ├─ company_country: {$lead->company_country}\n";
echo "  ├─ company_state: {$lead->company_state}\n";
echo "  └─ company_city: {$lead->company_city}\n";

// Mostrar como seria mapeado
echo "\n=== Mapeamento para Company ===\n";
echo "Company será criada com:\n";
echo "  ├─ name: " . ($lead->company_name ?? "{$lead->first_name} " . ($lead->last_name ?? 'Cliente')) . "\n";
echo "  ├─ email: " . ($lead->company_email ?? $lead->email) . "\n";
echo "  ├─ phone: " . ($lead->company_phone ?? $lead->whatsapp ?? '') . "\n";
echo "  ├─ document: " . ($lead->company_document ?? '(vazio)') . "\n";
echo "  ├─ niche: " . ($lead->company_niche ?? 'Não definido') . "\n";
echo "  ├─ country: " . ($lead->company_country ?? 'BR') . "\n";
echo "  ├─ state: " . ($lead->company_state ?? '(vazio)') . "\n";
echo "  └─ city: " . ($lead->company_city ?? '(vazio)') . "\n";

// Verificar se há uma company já vinculada
if ($lead->company_id) {
    $company = Company::find($lead->company_id);
    if ($company) {
        echo "\n=== Company Atual Vinculada (ID: {$company->id}) ===\n";
        echo "  ├─ name: {$company->name}\n";
        echo "  ├─ email: {$company->email}\n";
        echo "  ├─ phone: {$company->phone}\n";
        echo "  ├─ document: {$company->document}\n";
        echo "  ├─ niche: {$company->niche}\n";
        echo "  ├─ country: {$company->country}\n";
        echo "  ├─ state: {$company->state}\n";
        echo "  └─ city: {$company->city}\n";
    }
}

echo "\n✅ Teste concluído!\n";

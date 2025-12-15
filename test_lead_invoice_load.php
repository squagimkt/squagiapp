<?php
/**
 * Script de teste para verificar se a relação lead está sendo carregada corretamente nas faturas
 */

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Invoice;
use App\Models\Lead;

// Teste 1: Verificar se há faturas com lead_id
$invoicesWithLead = Invoice::where('lead_id', '!=', null)->limit(5)->get();
echo "=== Teste 1: Faturas com lead_id ===\n";
if ($invoicesWithLead->isEmpty()) {
    echo "Nenhuma fatura com lead_id encontrada\n";
} else {
    foreach ($invoicesWithLead as $invoice) {
        echo "Fatura #{$invoice->id}: lead_id = {$invoice->lead_id}\n";
    }
}

// Teste 2: Carregar com relação
echo "\n=== Teste 2: Carregando com relação lead ===\n";
$invoice = Invoice::with('lead')->where('lead_id', '!=', null)->first();
if ($invoice) {
    echo "Fatura #{$invoice->id}:\n";
    echo "  - lead_id (raw): {$invoice->lead_id}\n";
    echo "  - lead (relation): " . ($invoice->lead ? 'Carregado' : 'Não carregado') . "\n";
    if ($invoice->lead) {
        echo "  - lead name: {$invoice->lead->first_name} {$invoice->lead->last_name}\n";
        echo "  - lead email: {$invoice->lead->email}\n";
    }
} else {
    echo "Nenhuma fatura com lead encontrada\n";
}

// Teste 3: Criar fatura de um lead e verificar o carregamento
echo "\n=== Teste 3: Verificar estrutura ===\n";
$lead = Lead::where('id', '>', 0)->first();
if ($lead) {
    echo "Lead #{$lead->id} encontrado\n";
    $invoice = Invoice::where('lead_id', $lead->id)->first();
    if ($invoice) {
        echo "Fatura #{$invoice->id} vinculada ao lead\n";
        // Carregando com o controller
        echo "Verificando carregamento da relação...\n";
        $invoice->load(['company', 'lead', 'payments']);
        echo "  - invoice->company: " . ($invoice->company ? 'Carregado' : 'NULL') . "\n";
        echo "  - invoice->lead: " . ($invoice->lead ? 'Carregado' : 'NULL') . "\n";
        if ($invoice->lead) {
            echo "  - Nome completo: {$invoice->lead->first_name} {$invoice->lead->last_name}\n";
        }
    }
}

echo "\n✅ Teste concluído!\n";

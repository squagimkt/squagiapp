<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Lead;
use App\Models\Invoice;

echo "=== Verificar Leads Convertidos ===\n\n";

$lead = Lead::where('company_id', '!=', null)->first();
if ($lead) {
    echo "Lead convertido encontrado:\n";
    echo "  ID: {$lead->id}\n";
    echo "  Company ID: {$lead->company_id}\n";
    echo "  Full Data Filled: " . ($lead->full_data_filled ? 'SIM' : 'NÃO') . "\n";
    
    // Verificar invoices vinculadas
    $invoices = Invoice::where('lead_id', $lead->id)->get();
    echo "\n  Invoices do lead:\n";
    foreach ($invoices as $inv) {
        echo "    Invoice #{$inv->id}: company_id = " . ($inv->company_id ?? 'NULL') . "\n";
    }
} else {
    echo "Nenhum lead convertido encontrado\n";
}

<?php

// Simple script to check estimates
define('LARAVEL_START', microtime(true));

require __DIR__.'/vendor/autoload.php';

$app = require_once(__DIR__.'/bootstrap/app.php');

$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);

use App\Models\Estimate;

$estimates = Estimate::orderBy('id', 'desc')->limit(5)->get();

echo "\n=== ÚLTIMOS 5 ORÇAMENTOS ===\n\n";

foreach ($estimates as $est) {
    echo "ID: {$est->id}\n";
    echo "  Status: {$est->status}\n";
    echo "  company_id: " . ($est->company_id ? $est->company_id : 'NULL') . "\n";
    echo "  lead_id: " . ($est->lead_id ? $est->lead_id : 'NULL') . "\n";
    echo "  invoice_id: " . ($est->invoice_id ? $est->invoice_id : 'NULL') . "\n";
    
    if ($est->company_id) {
        $company = $est->company;
        echo "  → Empresa: " . ($company ? $company->name : 'NOT LOADED') . "\n";
    }
    if ($est->lead_id) {
        $lead = $est->lead;
        echo "  → Lead: " . ($lead ? "{$lead->first_name} {$lead->last_name}" : 'NOT LOADED') . "\n";
    }
    echo "\n";
}

?>

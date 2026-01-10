<?php

require 'vendor/autoload.php';
$app = require_once('bootstrap/app.php');

use App\Models\Lead;

// Simula a requisição que o frontend faz
$leads = Lead::orderBy('created_at', 'desc')->limit(1000)->get();

echo "\n=== LEADS ENCONTRADOS ===\n";
echo "Total: " . $leads->count() . "\n\n";

foreach ($leads->take(5) as $lead) {
    echo "ID: {$lead->id}\n";
    echo "  Nome: {$lead->first_name} {$lead->last_name}\n";
    echo "  Email: {$lead->email}\n";
    echo "  Company ID: " . ($lead->company_id ? $lead->company_id : 'NULL') . "\n";
    echo "\n";
}

?>

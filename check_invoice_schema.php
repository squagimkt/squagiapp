<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Invoice;
use Illuminate\Support\Facades\Schema;

echo "=== COLUNAS DA TABELA INVOICES ===\n";
$columns = Schema::getColumnListing('invoices');
echo "Colunas: " . implode(', ', $columns) . "\n";

echo "\n=== PRIMEIRO REGISTRO ===\n";
$invoice = Invoice::first();
if ($invoice) {
    echo json_encode($invoice->toArray(), JSON_PRETTY_PRINT) . "\n";
} else {
    echo "Nenhuma invoice encontrada\n";
}

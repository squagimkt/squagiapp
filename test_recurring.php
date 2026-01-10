<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Invoice;
use App\Services\InvoiceService;

$inv7 = Invoice::find(7);

echo "=== TESTANDO GERAÇÃO DE FATURAS RECORRENTES ===\n";
echo "Fatura ID: {$inv7->id}\n";
echo "Type: {$inv7->type}\n";
echo "is_recurring: " . ($inv7->is_recurring ? "true" : "false") . "\n";
echo "recurrence_period: {$inv7->recurrence_period}\n";
echo "infinite_recurrence: " . ($inv7->infinite_recurrence ? "true" : "false") . "\n";
echo "total_cycles: {$inv7->total_cycles}\n";

$service = new InvoiceService();
$service->generateRecurringInvoices($inv7);

echo "\n✓ Chamou generateRecurringInvoices()\n";

// Verificar faturas filhas
$children = $inv7->childInvoices()->get();
echo "\nFaturas filhas criadas: " . $children->count() . "\n";

foreach ($children as $child) {
    echo "  - ID {$child->id}: Ciclo {$child->cycle_number}, Vencimento {$child->duedate}\n";
}

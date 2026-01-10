<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use App\Models\Invoice;

$user = User::first();
$companyIds = $user->companies->pluck('id');

$paidInvoices = Invoice::whereIn('company_id', $companyIds)->where('status', 'paid')->get();
echo "Faturas PAGAS da empresa 1:\n";
foreach ($paidInvoices as $inv) {
    echo "  - ID: {$inv->id}, Data: {$inv->date}, Valor: {$inv->value}\n";
}

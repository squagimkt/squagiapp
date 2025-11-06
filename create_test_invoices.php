<?php

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$company = App\Models\Company::first();

if ($company) {
    // Criar fatura paga
    App\Models\Invoice::create([
        'company_id' => $company->id,
        'type' => 'Avulso',
        'hash' => bin2hex(random_bytes(16)),
        'date' => now(),
        'duedate' => now()->addDays(30),
        'status' => 'Pago',
        'total' => 150.00,
        'subtotal' => 150.00
    ]);
    
    // Criar fatura cancelada
    App\Models\Invoice::create([
        'company_id' => $company->id,
        'type' => 'Recorrente',
        'hash' => bin2hex(random_bytes(16)),
        'date' => now(),
        'duedate' => now()->addDays(15),
        'status' => 'Cancelado',
        'total' => 75.00,
        'subtotal' => 75.00
    ]);
    
    echo "Created test invoices!\n";
    echo "Current status distribution:\n";
    $stats = App\Models\Invoice::groupBy('status')
        ->selectRaw('status, count(*) as count, sum(total) as total_value')
        ->get();
    
    foreach ($stats as $stat) {
        echo "- {$stat->status}: {$stat->count} invoices, R$ {$stat->total_value}\n";
    }
} else {
    echo "No company found\n";
}
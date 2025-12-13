<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Company;

// Update Company "Thais" with the correct PIX key CNPJ
$company = Company::find(3); // Thais

if ($company) {
    echo "Updating company: " . $company->name . "\n";
    echo "Old CNPJ: " . $company->document . "\n";
    $company->update(['document' => '30.375.461/0001-00']);
    echo "New CNPJ: " . $company->document . "\n";
    echo "✓ Updated successfully!\n";
} else {
    echo "Company not found\n";
}

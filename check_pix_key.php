<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Company;

// Search for the company with the PIX key
$pixKey = '30375461000100';
$formatted = '30.375.461/0001-00';

echo "=== SEARCHING FOR PIX KEY COMPANY ===\n";
echo "PIX Key: " . $pixKey . "\n";
echo "Formatted: " . $formatted . "\n\n";

// Search by document (with or without formatting)
$company = Company::whereRaw("REPLACE(REPLACE(REPLACE(document, '.', ''), '/', ''), '-', '') = ?", [$pixKey])
    ->orWhere('document', $pixKey)
    ->orWhere('document', $formatted)
    ->first();

if ($company) {
    echo "✓ FOUND COMPANY:\n";
    echo "  ID: " . $company->id . "\n";
    echo "  Name: " . $company->name . "\n";
    echo "  Document: " . $company->document . "\n";
    echo "  Email: " . $company->email . "\n";
} else {
    echo "✗ Company NOT found with this PIX key\n\n";
    echo "=== ALL COMPANIES ===\n";
    $all = Company::all();
    foreach ($all as $c) {
        echo "ID: " . $c->id . " | Name: " . $c->name . " | Document: " . $c->document . "\n";
    }
}

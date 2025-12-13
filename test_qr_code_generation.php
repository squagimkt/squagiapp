<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Services\AsaasClient;
use App\Models\Invoice;

// Get the invoice from the URL hash
$hash = 'de4d12263507a1fe64c9fe687a525685';
$invoice = Invoice::where('hash', $hash)->with(['company', 'payments'])->first();

if (!$invoice) {
    echo "Invoice not found with hash: $hash\n";
    exit(1);
}

echo "=== INVOICE DETAILS ===\n";
echo "Invoice ID: " . $invoice->id . "\n";
echo "Invoice Total: " . $invoice->total . "\n";
echo "Invoice Status: " . $invoice->status . "\n";

if ($invoice->company) {
    echo "\n=== RECEIVER COMPANY ===\n";
    echo "Company ID: " . $invoice->company->id . "\n";
    echo "Company Name: " . $invoice->company->name . "\n";
    echo "Company Document: " . $invoice->company->document . "\n";
} else {
    echo "\nNo receiver company found!\n";
    exit(1);
}

// Calculate pending amount
$paidValue = $invoice->payments ? $invoice->payments->sum('value') : 0;
$pendingAmount = max(0, $invoice->total - $paidValue);

echo "\n=== PAYMENT INFO ===\n";
echo "Paid Value: " . $paidValue . "\n";
echo "Pending Amount: " . $pendingAmount . "\n";

if ($pendingAmount <= 0) {
    echo "Invoice is already fully paid!\n";
    exit(0);
}

// Test QR Code generation
echo "\n=== GENERATING QR CODE ===\n";

try {
    $client = new AsaasClient();
    // Use the fixed PIX key from the system
    $pixKey = '30375461000100';
    
    echo "PIX Key: " . $pixKey . "\n";
    echo "Amount: " . $pendingAmount . "\n";
    
    $result = $client->generateStaticQrCode($pendingAmount, $pixKey);
    
    // Print each field separately to avoid conversion errors
    echo "Result Keys: " . implode(", ", array_keys($result)) . "\n";
    
    if (isset($result['success'])) {
        echo "Success: " . ($result['success'] ? 'true' : 'false') . "\n";
    }
    if (isset($result['status'])) {
        echo "Status: " . intval($result['status']) . "\n";
    }
    if (isset($result['error'])) {
        if (is_array($result['error'])) {
            echo "Error (array): " . json_encode($result['error']) . "\n";
        } else {
            echo "Error: " . $result['error'] . "\n";
        }
    }
    
    if (isset($result['data'])) {
        if (is_array($result['data'])) {
            echo "Data keys: " . implode(", ", array_keys($result['data'])) . "\n";
            echo "Data (JSON): " . json_encode($result['data'], JSON_PRETTY_PRINT) . "\n";
        } else if (is_object($result['data'])) {
            echo "Data (object): " . json_encode($result['data'], JSON_PRETTY_PRINT) . "\n";
        } else {
            echo "Data: " . $result['data'] . "\n";
        }
    }
    
} catch (\Throwable $e) {
    echo "Exception Type: " . get_class($e) . "\n";
    echo "Exception: " . $e->getMessage() . "\n";
}

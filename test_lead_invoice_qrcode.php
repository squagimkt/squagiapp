<?php

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Invoice;
use App\Models\Asaas;
use App\Models\Mercadopago;

// Test invoice: b5ce89b37e89af3b1eb59f33 (ID: 66)
$invoice = Invoice::where('hash', 'b5ce89b37e89af3b1eb59f33')
    ->with(['asaas', 'mercadopago', 'lead', 'company'])
    ->firstOrFail();

echo "=== INVOICE DETAILS ===\n";
echo "Invoice ID: {$invoice->id}\n";
echo "Invoice Hash: {$invoice->hash}\n";
echo "Company ID: " . ($invoice->company_id ?? "NULL") . "\n";
echo "Lead ID: " . ($invoice->lead_id ?? "NULL") . "\n";
echo "Amount: {$invoice->amount}\n";
echo "Status: {$invoice->status}\n";

if ($invoice->lead) {
    echo "\n=== ASSOCIATED LEAD ===\n";
    echo "Lead Name: {$invoice->lead->name}\n";
    echo "Lead Email: {$invoice->lead->email}\n";
    echo "Lead Company: {$invoice->lead->company_name}\n";
    echo "Lead Document: {$invoice->lead->company_document}\n";
}

if ($invoice->company) {
    echo "\n=== ASSOCIATED COMPANY ===\n";
    echo "Company Name: {$invoice->company->name}\n";
}

echo "\n=== ASAAS RECORDS ===\n";
if ($invoice->asaas && $invoice->asaas->count() > 0) {
    echo "Found " . $invoice->asaas->count() . " Asaas record(s)\n";
    foreach ($invoice->asaas as $asaas) {
        echo "\n  Record ID: {$asaas->id}\n";
        echo "  Company ID: " . ($asaas->company_id ?? "NULL") . "\n";
        echo "  Lead ID: " . ($asaas->lead_id ?? "NULL") . "\n";
        echo "  QR Code ID: " . ($asaas->asaas_qrcode_id ?? "NULL") . "\n";
        echo "  Status: " . ($asaas->status ?? "NULL") . "\n";
        echo "  Link Expires At: " . ($asaas->link_expires_at?->format('Y-m-d H:i:s') ?? "NULL") . "\n";
        echo "  Link is EXPIRED: " . ($asaas->link_expires_at && $asaas->link_expires_at < now() ? "YES" : "NO") . "\n";
        echo "  Payload Image exists: " . (!empty($asaas->qrcode_image) ? "YES (length: " . strlen($asaas->qrcode_image) . ")" : "NO") . "\n";
        
        // Simulate the controller logic
        if ($asaas->status === 'pending' && $asaas->link_expires_at && $asaas->link_expires_at > now() && $asaas->qrcode_image) {
            echo "  ✅ Would be used as existing QR code\n";
            $qrCodeTest = 'data:image/png;base64,' . $asaas->qrcode_image;
            echo "  QR Code Image (first 50 chars): " . substr($qrCodeTest, 0, 50) . "...\n";
        } else {
            echo "  ❌ Would NOT be used (failed validation)\n";
            if ($asaas->status !== 'pending') echo "    - Status is not 'pending': " . $asaas->status . "\n";
            if (!$asaas->link_expires_at) echo "    - Link expires at is NULL\n";
            if ($asaas->link_expires_at && $asaas->link_expires_at < now()) echo "    - Link has expired\n";
            if (empty($asaas->qrcode_image)) echo "    - No qrcode_image\n";
        }
    }
} else {
    echo "NO ASAAS RECORDS FOUND\n";
}

echo "\n=== MERCADOPAGO RECORDS ===\n";
if ($invoice->mercadopago && $invoice->mercadopago->count() > 0) {
    echo "Found " . $invoice->mercadopago->count() . " Mercadopago record(s)\n";
    foreach ($invoice->mercadopago as $mp) {
        echo "\n  Record ID: {$mp->id}\n";
        echo "  Company ID: " . ($mp->company_id ?? "NULL") . "\n";
        echo "  Lead ID: " . ($mp->lead_id ?? "NULL") . "\n";
        echo "  Status: " . ($mp->status ?? "NULL") . "\n";
        echo "  QR Code exists: " . (!empty($mp->qr_code_url) ? "YES" : "NO") . "\n";
    }
} else {
    echo "NO MERCADOPAGO RECORDS FOUND\n";
}

echo "\n=== QUERY RESULTS ===\n";
echo "Asaas via relationship (invoice->asaas()): " . ($invoice->asaas && $invoice->asaas->count() > 0 ? "SUCCESS" : "FAILED") . "\n";
echo "Mercadopago via relationship (invoice->mercadopago()): " . ($invoice->mercadopago && $invoice->mercadopago->count() > 0 ? "SUCCESS" : "FAILED") . "\n";

// Try alternative query using lead_id
echo "\n=== ALTERNATIVE QUERIES ===\n";
$asaasByLeadId = Asaas::where('invoice_id', $invoice->id)->where('lead_id', $invoice->lead_id)->first();
echo "Asaas by lead_id query: " . ($asaasByLeadId ? "FOUND (ID: {$asaasByLeadId->id})" : "NOT FOUND") . "\n";

$mpByLeadId = Mercadopago::where('invoice_id', $invoice->id)->where('lead_id', $invoice->lead_id)->first();
echo "Mercadopago by lead_id query: " . ($mpByLeadId ? "FOUND (ID: {$mpByLeadId->id})" : "NOT FOUND") . "\n";

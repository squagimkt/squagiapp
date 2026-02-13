<?php

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Invoice;
use Illuminate\Support\Facades\Log;

// Simulate the controller action
$hash = 'b5ce89b37e89af3b1eb59f33';
$invoice = Invoice::where('hash', $hash)
    ->with(['items','payments','company','lead','clientCompany','asaas','mercadopago','user','estimate','parentInvoice'])
    ->firstOrFail();

$qrCode = null;
$qrCodeImage = null;
$qrCodeError = null;
$paymentMethod = null;

$paidValue = $invoice->payments()->sum('value') ?? 0;
$pendingAmount = max(0, $invoice->total - $paidValue);

// Get payment method config
$paymentMethodsConfig = \App\Models\PaymentMethodsConfig::get();
$defaultPaymentMethod = $paymentMethodsConfig->where('is_default', 1)->first()?->provider ?? 'asaas';

echo "=== CONTROLLER SIMULATION ===\n";
echo "Invoice: {$invoice->hash}\n";
echo "Paid: {$paidValue}\n";
echo "Total: {$invoice->total}\n";
echo "Pending: {$pendingAmount}\n";
echo "Default Payment Method: {$defaultPaymentMethod}\n\n";

if ($pendingAmount > 0 && $defaultPaymentMethod === 'asaas') {
    echo "=== CHECKING FOR EXISTING QR CODE ===\n";
    $existingQrCode = $invoice->asaas()
        ->where('status', 'pending')
        ->where('link_expires_at', '>', now())
        ->latest('created_at')
        ->first();
    
    if ($existingQrCode) {
        echo "Found existing QR code! Record ID: {$existingQrCode->id}\n";
        
        if ($existingQrCode->qrcode_image) {
            $qrCode = $existingQrCode->qrcode_payload;
            $qrCodeImage = 'data:image/png;base64,' . $existingQrCode->qrcode_image;
            $paymentMethod = 'asaas';
            
            echo "✓ QR Code Image set!\n";
            echo "  Length: " . strlen($qrCodeImage) . "\n";
            echo "  First 80 chars: " . substr($qrCodeImage, 0, 80) . "\n";
            echo "  Payload: " . ($qrCode ? "EXISTS" : "NULL") . "\n";
        } else {
            echo "✗ No qrcode_image in record!\n";
        }
    } else {
        echo "✗ No existing QR code found\n";
    }
}

echo "\n=== RESPONSE THAT WOULD BE SENT TO FRONTEND ===\n";
echo "qrCode: " . ($qrCode ? "EXISTS" : "NULL") . "\n";
echo "qrCodeImage: " . ($qrCodeImage ? "EXISTS (length: " . strlen($qrCodeImage) . ")" : "NULL") . "\n";
echo "qrCodeError: " . ($qrCodeError ?? "NULL") . "\n";
echo "paymentMethod: " . ($paymentMethod ?? "NULL") . "\n";

if ($qrCodeImage) {
    echo "\n=== QR CODE IMAGE DETAILS ===\n";
    echo "Starts with 'data:image/': " . (strpos($qrCodeImage, 'data:image/') === 0 ? "YES" : "NO") . "\n";
    echo "Starts with 'data:image/png;base64,': " . (strpos($qrCodeImage, 'data:image/png;base64,') === 0 ? "YES" : "NO") . "\n";
    echo "Contains valid Base64: " . (preg_match('/^data:image\/png;base64,[A-Za-z0-9+\/=]+$/', $qrCodeImage) ? "YES" : "NO") . "\n";
}

echo "\n=== FRONTEND DISPLAY CONDITION ===\n";
echo "Vue condition: v-if=\"qrCodeImage && qrCodeImage.startsWith('data:') && !isMercadopagoProvider\"\n";
echo "qrCodeImage exists: " . ($qrCodeImage ? "YES" : "NO") . "\n";
echo "qrCodeImage.startsWith('data:'): " . ($qrCodeImage && strpos($qrCodeImage, 'data:') === 0 ? "YES" : "NO") . "\n";
echo "isMercadopagoProvider: NO (paymentMethod is '{$paymentMethod}')\n";
echo "Result: " . (($qrCodeImage && strpos($qrCodeImage, 'data:') === 0 && $paymentMethod !== 'mercadopago') ? "✅ SHOULD DISPLAY" : "❌ SHOULD NOT DISPLAY") . "\n";

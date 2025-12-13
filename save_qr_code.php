<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Services\AsaasClient;

// Generate QR Code
$client = new AsaasClient();
$result = $client->generateStaticQrCode(120, '30375461000100');

if ($result['success'] && !empty($result['data']['encodedImage'])) {
    $imageData = $result['data']['encodedImage'];
    
    // Save to public folder
    $filename = 'qr_code_test_' . time() . '.png';
    $filepath = public_path($filename);
    
    // Decode base64 and save
    $imageContent = base64_decode($imageData);
    file_put_contents($filepath, $imageContent);
    
    echo "✓ QR Code saved to: /public/{$filename}\n";
    echo "✓ Image URL: http://localhost:8000/{$filename}\n";
    echo "\nQR Code Details:\n";
    echo "- Payload: " . $result['data']['payload'] . "\n";
    echo "- ID: " . $result['data']['id'] . "\n";
    echo "- Allows Multiple Payments: " . ($result['data']['allowsMultiplePayments'] ? 'Yes' : 'No') . "\n";
}

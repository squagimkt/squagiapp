<?php
/**
 * Test script to verify the new endpoints for service and invoice retrieval in JSON format
 */

require 'vendor/autoload.php';
require 'bootstrap/app.php';

use Illuminate\Foundation\Application;

$app = require_once 'bootstrap/app.php';

// Get a service with waiting_payment status
$service = \App\Models\Service::where('status', 'waiting_payment')->first();

if (!$service) {
    $service = \App\Models\Service::first();
}

if (!$service) {
    echo "❌ No services found in database\n";
    exit;
}

echo "📌 Testing endpoints with Service #" . $service->id . "\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

// Test 1: /admin/services/{service} endpoint
echo "✅ Test 1: GET /admin/services/{$service->id}\n";
try {
    $response = @file_get_contents("http://localhost/admin/services/{$service->id}");
    if ($response === false) {
        echo "   ❌ Failed to fetch endpoint\n";
    } else {
        $data = json_decode($response, true);
        if (json_last_error() === JSON_ERROR_NONE && !empty($data)) {
            echo "   ✅ Response OK\n";
            echo "   📍 Service ID: " . ($data['id'] ?? 'N/A') . "\n";
            echo "   📍 Status: " . ($data['status'] ?? 'N/A') . "\n";
            echo "   📍 Type: " . ($data['type'] ?? 'N/A') . "\n";
        } else {
            echo "   ❌ Invalid JSON response\n";
            echo "   Response: " . substr($response, 0, 100) . "\n";
        }
    }
} catch (\Exception $e) {
    echo "   ❌ Exception: " . $e->getMessage() . "\n";
}

// Test 2: Create a test invoice to check the endpoint
echo "\n✅ Test 2: Testing Invoice endpoint\n";
$invoice = \App\Models\Invoice::first();

if ($invoice) {
    echo "   Testing with Invoice #" . $invoice->id . "\n";
    try {
        $response = @file_get_contents("http://localhost/admin/invoices/{$invoice->id}");
        if ($response === false) {
            echo "   ❌ Failed to fetch endpoint\n";
        } else {
            $data = json_decode($response, true);
            if (json_last_error() === JSON_ERROR_NONE && !empty($data)) {
                echo "   ✅ Response OK\n";
                echo "   📍 Invoice ID: " . ($data['id'] ?? 'N/A') . "\n";
                echo "   📍 Status: " . ($data['status'] ?? 'N/A') . "\n";
                echo "   📍 Total: " . ($data['total'] ?? 'N/A') . "\n";
            } else {
                echo "   ❌ Invalid JSON response\n";
                echo "   Response: " . substr($response, 0, 100) . "\n";
            }
        }
    } catch (\Exception $e) {
        echo "   ❌ Exception: " . $e->getMessage() . "\n";
    }
} else {
    echo "   ℹ️  No invoices found for testing\n";
}

echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "✅ Endpoint tests completed!\n";
?>

<?php
/**
 * Test to verify the ServiceController::show() endpoint fix
 * Should return JSON response without "count() on non-countable" error
 */

require 'bootstrap/app.php';

use Illuminate\Testing\TestResponse;
use App\Models\Service;
use App\Models\User;

$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "\n🧪 Teste: ServiceController::show() endpoint fix\n";
echo "=" . str_repeat("=", 60) . "\n\n";

try {
    // Get test service and user
    $service = Service::find(1);
    $user = User::first();
    
    if (!$service) {
        echo "❌ Service ID 1 not found\n";
        exit(1);
    }
    
    if (!$user) {
        echo "❌ No user found\n";
        exit(1);
    }
    
    echo "✓ Service found: ID " . $service->id . ", Type: " . $service->type . "\n";
    echo "✓ User: " . $user->email . "\n\n";
    
    // Test the endpoint using internal app call
    echo "📡 Testing /admin/services/{id} endpoint...\n";
    
    $app['request'] = $request = \Illuminate\Http\Request::create("/admin/services/{$service->id}");
    $app['auth']->setUser($user);
    
    // Directly call the controller method
    $controller = new \App\Http\Controllers\Admin\ServiceController();
    $response = $controller->show($service);
    
    $statusCode = $response->getStatusCode();
    $data = json_decode($response->getContent(), true);
    
    echo "✓ Status Code: $statusCode\n";
    
    if ($statusCode === 200) {
        echo "✅ SUCCESS! Endpoint returned 200\n\n";
        echo "Response Data:\n";
        echo "- ID: " . $data['id'] . "\n";
        echo "- Type: " . $data['type'] . "\n";
        echo "- Work Type: " . ($data['work_type'] ?? 'null') . "\n";
        echo "- Priority: " . ($data['priority'] ?? 'null') . "\n";
        echo "- Status: " . ($data['status'] ?? 'null') . "\n";
        echo "\n✅ FIX CONFIRMED! No 'count() on non-countable' error!\n";
    } else {
        echo "❌ Unexpected status code: $statusCode\n";
        echo "Response: " . json_encode($data, JSON_PRETTY_PRINT) . "\n";
    }
    
} catch (\Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . " (Line " . $e->getLine() . ")\n";
    echo "\nStack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}

echo "\n";

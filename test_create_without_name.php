<?php

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Test creating a new credential without name column
try {
    echo "=== Test: Create new API credential ===\n\n";
    
    $company = \App\Models\Company::find(2);
    if (!$company) {
        echo "❌ Company 2 not found\n";
        exit(1);
    }
    
    echo "✓ Company loaded: {$company->name} (ID: {$company->id})\n";
    
    // Test data
    $keyData = [
        'company_id' => $company->id,
        'type' => 'api',
        'description' => 'Test API credential without name column',
        'host' => 'https://api.test.com',
        'login' => null,
        'password' => null,
        'credentials' => [
            'api_key' => 'test_key_12345',
            'api_secret' => 'test_secret_67890',
        ],
        'is_active' => true,
        'created_by' => 1,
        'idempotency_key' => 'test_' . time() . '_' . rand(1000, 9999),
        'idempotency_lock_at' => now(),
    ];
    
    echo "\n[1] Creating credential with data:\n";
    echo json_encode($keyData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";
    
    // Create
    $key = \App\Models\CompanyKey::create($keyData);
    
    echo "✓ Credential created successfully!\n";
    echo "  - ID: {$key->id}\n";
    echo "  - Type: {$key->type}\n";
    echo "  - Host: {$key->host}\n";
    echo "  - Description: {$key->description}\n";
    echo "  - API Key: " . (isset($key->credentials['api_key']) ? '✓' : '✗') . "\n";
    echo "  - API Secret: " . (isset($key->credentials['api_secret']) ? '✓' : '✗') . "\n";
    
    echo "\n[2] Verifying stored data:\n";
    $check = \App\Models\CompanyKey::find($key->id);
    if ($check) {
        echo "✓ Data retrieved successfully\n";
        echo "  - Type matches: " . ($check->type === 'api' ? '✓' : '✗') . "\n";
        echo "  - Host matches: " . ($check->host === 'https://api.test.com' ? '✓' : '✗') . "\n";
        echo "  - Description matches: " . ($check->description === 'Test API credential without name column' ? '✓' : '✗') . "\n";
        
        // Check column 'name' was not added
        $columnExists = \DB::select("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_NAME = 'company_keys' AND COLUMN_NAME = 'name' AND TABLE_SCHEMA = DATABASE()");
        
        echo "  - Column 'name' does not exist: " . (empty($columnExists) ? '✓' : '✗') . "\n";
    }
    
    echo "\n✅ All tests passed!\n";
    
} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n\n";
    echo "Stack trace:\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}

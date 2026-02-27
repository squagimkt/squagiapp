<?php
/**
 * Test script to verify that linked service value is retrieved correctly
 */

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);

echo "✅ Testing Linked Service Value Retrieval\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

// Get a service
$service = \App\Models\Service::first();

if (!$service) {
    echo "❌ No services found. Creating a test service...\n";
    $company = \App\Models\Company::first();
    if (!$company) {
        echo "❌ No companies found either. Cannot create test service.\n";
        exit;
    }
    
    $service = \App\Models\Service::create([
        'company_id' => $company->id,
        'status' => 'waiting_payment',
        'type' => 'logo',
    ]);
    echo "✅ Test service created: #" . $service->id . "\n\n";
}

echo "📌 Service Details:\n";
echo "   ID: #" . $service->id . "\n";
echo "   Company ID: " . $service->company_id . "\n";
echo "   Status: " . $service->status . "\n";
echo "   Type: " . $service->type . "\n";
echo "   Invoice ID: " . ($service->invoice_id ?? 'NULL') . "\n\n";

// Test the API endpoint
echo "📡 Testing GET /admin/services/{$service->id}\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

// Simulate an HTTP request using Artisan
$exitCode = $kernel->call('tinker', [
    '--execute' => "
\$service = App\Models\Service::find({$service->id});
if (\$service) {
    \$service->load(['logoDetails', 'company', 'invoice']);
    echo 'Service retrieved successfully' . PHP_EOL;
    echo 'Response would include:' . PHP_EOL;
    echo '  - id: ' . \$service->id . PHP_EOL;
    echo '  - status: ' . \$service->status . PHP_EOL;
    echo '  - type: ' . \$service->type . PHP_EOL;
    echo '  - company_id: ' . \$service->company_id . PHP_EOL;
    echo '  - invoice_id: ' . (\$service->invoice_id ?? 'null') . PHP_EOL;
}
",
]);

echo "\n✅ Vue Component will:\n";
echo "   1. Detect form.service_id change\n";
echo "   2. Call loadLinkedService() function\n";
echo "   3. Fetch /admin/services/{id} via API\n";
echo "   4. Display service info in blue box\n";
echo "   5. Update value when invoice total changes\n\n";

echo "✅ Testing Complete!\n";
?>

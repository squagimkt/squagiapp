<?php

// Test HTTP Logo POST request
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';

$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Company;
use Illuminate\Http\Request;

try {
    // Get the first company
    $company = Company::first();
    if (!$company) {
        echo "❌ No companies found!\n";
        exit(1);
    }
    
    // Authenticate as first user
    auth()->loginUsingId(1);
    
    echo "🔐 User authenticated: " . auth()->user()->name . "\n";
    echo "📦 Using company: " . $company->name . " (ID: " . $company->id . ")\n";
    echo "📤 Simulating AJAX POST request...\n\n";
    
    // Create a mock POST request with JSON data
    $data = [
        'company_id' => $company->id,
        'priority' => 'low',
        'type' => 'development',
        'logo_elements' => 'Test element',
        'products_description' => 'Test description',
        'long_term_goals' => '',
        'logo_reason' => '',
        'desired_feelings' => '',
        'main_competitors' => '',
        'competitors_differentials' => '',
        'target_audience' => '',
        'preferred_style' => '',
        'preferred_colors' => '',
        'colors_to_avoid' => '',
        'inspiring_logos' => '',
        'inspiring_logos_observations' => '',
        'typography_style' => '',
    ];
    
    // Create request with AJAX headers
    $request = Request::create(
        '/admin/logos',
        'POST',
        $data,
        [], // cookies
        [], // files
        [
            'HTTP_X-REQUESTED-WITH' => 'XMLHttpRequest',
            'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
        ]
    );
    
    // Set the user
    $request->setUserResolver(function () {
        return auth()->user();
    });
    
    // Get the form request validator
    $formRequest = app(\App\Http\Requests\StoreServiceLogoRequest::class);
    $formRequest->setUserResolver(function () {
        return auth()->user();
    });
    
    // Merge request data
    $formRequest->merge($request->all());
    
    echo "📋 Request data:\n";
    echo "   - company_id: " . $formRequest->company_id . "\n";
    echo "   - priority: " . $formRequest->priority . "\n";
    echo "   - type: " . $formRequest->type . "\n";
    echo "   - logo_elements: " . $formRequest->logo_elements . "\n";
    echo "   - products_description: " . $formRequest->products_description . "\n";
    echo "   - isXmlHttpRequest: " . ($formRequest->isXmlHttpRequest() ? 'true' : 'false') . "\n";
    echo "   - expectsJson: " . ($formRequest->expectsJson() ? 'true' : 'false') . "\n";
    
    // Call the controller method directly
    $controller = new \App\Http\Controllers\Admin\LogoController();
    $response = $controller->store($formRequest);
    
    echo "\n📦 Response Details:\n";
    echo "   - Status: " . $response->status() . "\n";
    echo "   - Content-Type: " . $response->headers->get('Content-Type') . "\n";
    
    $content = $response->getContent();
    echo "   - Body: " . substr($content, 0, 200) . (strlen($content) > 200 ? '...' : '') . "\n";
    
    // Verify it's JSON
    $decoded = json_decode($content, true);
    if ($decoded) {
        echo "\n✅ Response is valid JSON\n";
        echo "   - success: " . ($decoded['success'] ? 'true' : 'false') . "\n";
        echo "   - message: " . $decoded['message'] . "\n";
        if (isset($decoded['service_id'])) {
            echo "   - service_id: " . $decoded['service_id'] . "\n";
        }
    } else {
        echo "\n❌ Response is NOT JSON\n";
    }
    
    echo "\n✅ Test completed successfully!\n";

} catch (\Throwable $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . " Line: " . $e->getLine() . "\n";
    echo "\nStack:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}

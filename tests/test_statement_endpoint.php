<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

// Simulate a request to test the endpoint
$request = Illuminate\Http\Request::create(
    '/admin/finances/statement/json',
    'GET',
    [
        'start_date' => '2026-01-01',
        'end_date' => '2026-01-31',
        'type' => '',
        'search' => '',
        'per_page' => 10
    ]
);

// Authenticate the user manually for testing
$user = \App\Models\User::where('email', 'cesar@squagi.com.br')->first();
$request->setUserResolver(function () use ($user) {
    return $user;
});

// Get the application container
$app = $kernel->getApplication();

// Resolve and call the controller manually
$controller = new \App\Http\Controllers\Admin\FinancialStatementController();
$response = $controller->listJson($request);

// Output the response
if ($response instanceof \Illuminate\Http\JsonResponse) {
    echo "Response Status: " . $response->status() . "\n";
    echo "Response Body:\n";
    echo json_encode($response->getData(true), JSON_PRETTY_PRINT) . "\n";
} else {
    echo "Response:\n";
    echo var_export($response, true) . "\n";
}

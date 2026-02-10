<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use App\Models\Invoice;
use App\Models\Expense;
use Illuminate\Support\Facades\Auth;

// Login as first user
auth()->loginUsingId(1);

// Get the controller
$controller = new \App\Http\Controllers\Api\FinancialStatementController();

// Create a mock request
$request = new \Illuminate\Http\Request();
$request->merge([
    'per_page' => 25,
    'page' => 1,
    'type' => '',
    'q' => '',
    'start_date' => '2026-01-01',
    'end_date' => '2026-01-31',
]);

// Call the statement method
$response = $controller->statement($request);

// Get the JSON data
$data = json_decode($response->content(), true);

echo "Response:\n";
echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

<?php
require 'bootstrap/app.php';
require 'vendor/autoload.php';

use App\Models\User;

$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Get a logged in user
$user = User::first();

echo "Testing /admin/services/1 endpoint...\n";
echo "User: " . ($user ? $user->email : 'None') . "\n";

// Make the request using the internal app testing
$response = app('Illuminate\Testing\TestResponse');
try {
    $response = \Illuminate\Support\Facades\Http::withHeaders(['Accept' => 'application/json'])
        ->actingAs($user)
        ->get('http://localhost:8000/admin/services/1');
    $code = $response->status();
} catch (\Exception $e) {
    // Fallback: use curl without auth to show the error is gone
    $ch = curl_init('http://localhost:8000/admin/services/1');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Accept: application/json'));

    $response = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
}

echo "Status Code: " . $code . "\n";

if ($error) {
    echo "CURL Error: " . $error . "\n";
} else {
    echo "Response:\n";
    $data = json_decode($response, true);
    if ($data) {
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
    } else {
        echo $response . "\n";
    }
}

curl_close($ch);

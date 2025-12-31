<?php

$email = 'manual-test-' . time() . '@test.com';
echo "Testing with email: $email\n\n";

// Test rate limiting for login (5 per minute)
echo "=== Testing LOGIN Rate Limiting (5 per minute) ===\n";
for ($i = 1; $i <= 7; $i++) {
    $ch = curl_init('http://localhost:8000/api/login');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 2);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'email' => $email,
        'password' => 'wrong'
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    echo "Request $i: HTTP $httpCode";
    if ($httpCode == 429) {
        echo " ✓ Rate limited (expected)\n";
    } else {
        echo "\n";
    }
    sleep(1); // Small delay between requests
}

// Check database records
echo "\n=== Checking Database Records ===\n";
require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Http\Kernel')->handle(
    $request = \Illuminate\Http\Request::capture()
);

$count = \DB::table('login_attempts')->where('email', $email)->count();
echo "Login attempts recorded: $count\n";

$records = \DB::table('login_attempts')->where('email', $email)->get();
foreach ($records as $record) {
    echo "  - " . $record->attempted_at . " | Success: " . ($record->success ? 'Yes' : 'No') . " | Reason: " . $record->reason . "\n";
}

<?php
/**
 * Test script for API Lead Creation
 * 
 * Run via CLI: php test_create_lead.php
 * 
 * Before running:
 * 1. Ensure you have an API token (created in admin > Configurações > Integração)
 * 2. Replace YOUR_TOKEN_HERE with your actual token
 * 3. Adjust the API_BASE_URL if running on a different domain
 */

// Configuration
// Replace with your actual API token
$API_TOKEN = 'api_1d735d109af1079126ec65bfbd5cd694ff85701108c592b990a7af3a97613f23'; // Your provided token
$API_BASE_URL = 'http://localhost:8000/api/integration';

// Test 1: Create lead with email
echo "Test 1: Create lead with email\n";
echo str_repeat("-", 50) . "\n";

$payload = [
    'name' => 'John Doe',
    'email' => 'john.doe@example.com',
    'phone' => '+55 11 999999999',
    'notes' => 'Test lead from API - Created via CLI',
    'sources' => 'API Test',
    'request_cost' => 15.50
];

echo "Payload: " . json_encode($payload, JSON_PRETTY_PRINT) . "\n\n";

$response = makeApiRequest('POST', $API_BASE_URL . '/leads', $payload, $API_TOKEN);
echo "Response: " . json_encode($response, JSON_PRETTY_PRINT) . "\n\n";

// Test 2: Create lead with only phone (email optional)
echo "Test 2: Create lead with phone only\n";
echo str_repeat("-", 50) . "\n";

$payload2 = [
    'name' => 'Maria Silva',
    'phone' => '+55 21 987654321',
    'notes' => 'Lead with phone only'
];

echo "Payload: " . json_encode($payload2, JSON_PRETTY_PRINT) . "\n\n";

$response2 = makeApiRequest('POST', $API_BASE_URL . '/leads', $payload2, $API_TOKEN);
echo "Response: " . json_encode($response2, JSON_PRETTY_PRINT) . "\n\n";

// Test 3: Split name into first and last name
echo "Test 3: Auto-split two-word name\n";
echo str_repeat("-", 50) . "\n";

$payload3 = [
    'name' => 'Carlos Fernando',
    'email' => 'carlos@example.com',
    'notes' => 'Name should be split: first=Carlos, last=Fernando'
];

echo "Payload: " . json_encode($payload3, JSON_PRETTY_PRINT) . "\n\n";

$response3 = makeApiRequest('POST', $API_BASE_URL . '/leads', $payload3, $API_TOKEN);
echo "Response: " . json_encode($response3, JSON_PRETTY_PRINT) . "\n\n";

// Test 4: Test with explicit first_name and last_name
echo "Test 4: Explicit first_name and last_name\n";
echo str_repeat("-", 50) . "\n";

$payload4 = [
    'name' => 'Ana',
    'last_name' => 'Costa',
    'email' => 'ana.costa@example.com',
    'phone' => '+55 85 999888777'
];

echo "Payload: " . json_encode($payload4, JSON_PRETTY_PRINT) . "\n\n";

$response4 = makeApiRequest('POST', $API_BASE_URL . '/leads', $payload4, $API_TOKEN);
echo "Response: " . json_encode($response4, JSON_PRETTY_PRINT) . "\n\n";

/**
 * Helper function to make API requests
 */
function makeApiRequest($method, $url, $data = null, $token = null)
{
    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

    $headers = [
        'Content-Type: application/json',
    ];

    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    if ($data && ($method === 'POST' || $method === 'PUT' || $method === 'PATCH')) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);

    curl_close($ch);

    if ($error) {
        return [
            'error' => 'cURL Error: ' . $error,
            'http_code' => $httpCode
        ];
    }

    return [
        'http_code' => $httpCode,
        'data' => json_decode($response, true)
    ];
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "Testing complete!\n";
echo "Check your Squagi database to verify the leads were created.\n";

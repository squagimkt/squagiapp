<?php
require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

// Set up facades
Illuminate\Support\Facades\DB::setFacadeApplication($app);
Illuminate\Support\Facades\Config::setFacadeApplication($app);

// Test 1: Database connection
echo "=== TEST 1: Database Connection ===\n";
try {
    $count = Illuminate\Support\Facades\DB::table('login_attempts')->count();
    echo "✓ Database OK. Login attempts records: {$count}\n\n";
} catch (Exception $e) {
    echo "✗ Database Error: {$e->getMessage()}\n\n";
    exit(1);
}

// Test 2: Create a test login attempt
echo "=== TEST 2: Creating Test Login Attempt ===\n";
try {
    $attempt = \App\Models\LoginAttempt::create([
        'email' => 'test@example.com',
        'ip_address' => '127.0.0.1',
        'attempted_at' => now(),
        'success' => false,
        'reason' => 'invalid_password'
    ]);
    echo "✓ Created login attempt ID: {$attempt->id}\n\n";
} catch (Exception $e) {
    echo "✗ Error creating attempt: {$e->getMessage()}\n\n";
    exit(1);
}

// Test 3: Test LoginAttemptService
echo "=== TEST 3: Testing LoginAttemptService ===\n";
try {
    $service = new \App\Services\LoginAttemptService();
    
    // Record multiple failed attempts
    for ($i = 1; $i <= 5; $i++) {
        $service->recordAttempt('brute-force@test.com', false, 'invalid_password');
        echo "  → Recorded failed attempt {$i}\n";
    }
    
    // Check if account is locked
    $isLocked = $service->isAccountLocked('brute-force@test.com');
    echo $isLocked ? "✓ Account is LOCKED (expected after 5 attempts)\n" : "✗ Account NOT locked\n";
    
    // Check failed attempts count
    $failedCount = $service->getFailedAttemptsLast15Minutes('brute-force@test.com');
    echo "  → Failed attempts in last 15 min: {$failedCount}\n\n";
} catch (Exception $e) {
    echo "✗ Service Error: {$e->getMessage()}\n";
    echo $e->getTraceAsString() . "\n\n";
    exit(1);
}

// Test 4: Test rate limiter configuration
echo "=== TEST 4: Rate Limiter Configuration ===\n";
try {
    $config = config('auth.throttle');
    if ($config) {
        echo "✓ Rate limiter config found:\n";
        foreach ($config as $key => $value) {
            echo "  - {$key}: {$value}\n";
        }
        echo "\n";
    } else {
        echo "✗ No rate limiter config found\n\n";
    }
} catch (Exception $e) {
    echo "✗ Config Error: {$e->getMessage()}\n\n";
}

// Test 5: Check session configuration
echo "=== TEST 5: Session Configuration ===\n";
$sessionDriver = config('session.driver');
$sessionEncrypt = config('session.encrypt');
$cacheStore = config('cache.default');

echo "  - Session Driver: {$sessionDriver} " . ($sessionDriver === 'redis' ? '✓' : '(should be redis)') . "\n";
echo "  - Session Encrypt: " . ($sessionEncrypt ? 'true ✓' : 'false') . "\n";
echo "  - Cache Store: {$cacheStore}\n\n";

// Test 6: RouteServiceProvider rate limiters
echo "=== TEST 6: RouteServiceProvider ===\n";
try {
    $app->make(\App\Providers\RouteServiceProvider::class);
    echo "✓ RouteServiceProvider registered successfully\n";
    
    // Try to get a rate limiter instance
    $limiter = $app->make(\Illuminate\Cache\RateLimiter::class);
    echo "✓ RateLimiter instance available\n\n";
} catch (Exception $e) {
    echo "✗ Provider Error: {$e->getMessage()}\n\n";
}

echo "=== ALL TESTS COMPLETED ===\n";
echo "Database state: " . DB::table('login_attempts')->count() . " total records\n";

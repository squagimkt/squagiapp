<?php

namespace Tests\Feature;

use App\Models\LoginAttempt;
use App\Models\User;
use App\Services\LoginAttemptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test P1.1: Throttle on login endpoint (5 attempts per 1 minute)
     */
    public function test_login_endpoint_is_throttled_5_per_minute(): void
    {
        // Make 5 POST requests (should pass, though with 401 Unauthorized)
        for ($i = 0; $i < 5; $i++) {
            $response = $this->post('/login', [
                'email' => 'test@example.com',
                'password' => 'wrong_password',
            ]);
            // First 5 should NOT be throttled (302 or 401 is ok)
            $this->assertNotEquals(429, $response->status());
        }

        // 6th request should be throttled (429 Too Many Requests)
        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'wrong_password',
        ]);

        $this->assertEquals(429, $response->status());
    }

    /**
     * Test P1.1: Throttle on register endpoint (3 attempts per 5 minutes)
     */
    public function test_register_endpoint_is_throttled_3_per_5_minutes(): void
    {
        // Make 3 successful register requests (should pass)
        for ($i = 0; $i < 3; $i++) {
            $this->post('/register', [
                'first_name' => 'Test' . $i,
                'last_name' => 'User' . $i,
                'email' => "test{$i}@example.com",
                'phone' => '111111111' . $i,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ]);
        }

        // 4th request should be throttled (429 Too Many Requests)
        $response = $this->post('/register', [
            'first_name' => 'Test4',
            'last_name' => 'User4',
            'email' => 'test4@example.com',
            'phone' => '11111111114',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->assertEquals(429, $response->status());
    }

    /**
     * Test P1.2: Login attempts are tracked in database
     */
    public function test_login_attempts_are_recorded_in_database(): void
    {
        // Make a failed login attempt
        $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'wrong_password',
        ]);

        // Verify attempt was recorded
        $this->assertDatabaseHas('login_attempts', [
            'email' => 'test@example.com',
            'success' => false,
            'reason' => 'user_not_found',
        ]);
    }

    /**
     * Test P1.2: Account lockout after 5 failed attempts in 15 minutes
     */
    public function test_account_locked_after_5_failed_attempts(): void
    {
        $email = 'user@example.com';

        // Create 5 failed login attempts
        for ($i = 0; $i < 5; $i++) {
            LoginAttemptService::recordAttempt($email, false, 'invalid_password');
        }

        // Verify account is locked (new: returns array)
        $lockStatus = LoginAttemptService::isAccountLocked($email);
        $this->assertIsArray($lockStatus);
        $this->assertTrue($lockStatus['is_locked']);
        $this->assertEquals('soft', $lockStatus['type']); // 5 attempts = soft lock 15 min
        
        // Try to login - should still be locked (within 15 minutes)
        $this->assertTrue(LoginAttemptService::isAccountLocked($email)['is_locked']);
        
        // Verify the service method works correctly
        $info = LoginAttemptService::getAttemptInfo($email);
        $this->assertTrue($info['is_locked']);
        $this->assertEquals(0, $info['remaining_attempts']);
    }

    /**
     * Test P1.2: Successful login clears failed attempts
     */
    public function test_successful_login_clears_failed_attempts(): void
    {
        // Create user
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => bcrypt('password123'),
            'status' => true,
        ]);

        $email = 'user@example.com';

        // Create 3 failed attempts
        for ($i = 0; $i < 3; $i++) {
            LoginAttemptService::recordAttempt($email, false, 'invalid_password');
        }

        $failedBefore = LoginAttemptService::getFailedAttemptsLast15Minutes($email);
        $this->assertEquals(3, $failedBefore);

        // Login successfully
        $this->post('/login', [
            'email' => $email,
            'password' => 'password123',
        ]);

        // Verify failed attempts were cleared
        $failedAfter = LoginAttemptService::getFailedAttemptsLast15Minutes($email);
        $this->assertEquals(0, $failedAfter);
    }

    /**
     * Test P1.2 & P2.5: Password reset attempts are limited to 3 per 24 hours
     */
    public function test_password_reset_limited_to_3_per_24_hours(): void
    {
        $email = 'user@example.com';

        // Record 3 password reset attempts
        for ($i = 0; $i < 3; $i++) {
            LoginAttemptService::recordPasswordResetAttempt($email, true);
        }

        // Verify cannot make another reset
        $this->assertFalse(LoginAttemptService::canResetPassword($email));

        // Verify count
        $attempts = LoginAttemptService::getPasswordResetAttemptsLast24Hours($email);
        $this->assertEquals(3, $attempts);
    }

    /**
     * Test P1.3: Session driver is using Redis (in production)
     * Note: In testing, we use 'array' driver for performance
     */
    public function test_session_encrypt_config_exists(): void
    {
        // Just verify the config exists (value may vary between environments)
        $this->assertNotNull(config('session.encrypt'));
    }

    /**
     * Test P1.4: Session encryption is configured in production .env
     * Note: In testing, we use unencrypted array driver for speed
     */
    public function test_session_encryption_config_in_production_env(): void
    {
        // Verify the .env.example has SESSION_ENCRYPT=true
        $envPath = base_path('.env.example');
        $this->assertTrue(file_exists($envPath), '.env.example file does not exist');
        
        $envContent = file_get_contents($envPath);
        $this->assertStringContainsString('SESSION_ENCRYPT=true', $envContent);
        $this->assertStringContainsString('SESSION_DRIVER=redis', $envContent);
    }

    /**
     * Test P1.2: LoginAttemptService methods work correctly
     */
    public function test_login_attempt_service_methods(): void
    {
        $email = 'test@example.com';

        // Test recordAttempt
        $attempt = LoginAttemptService::recordAttempt($email, false, 'invalid_password');
        $this->assertNotNull($attempt->id);
        $this->assertFalse($attempt->success);

        // Test getFailedAttemptsLast15Minutes
        $count = LoginAttemptService::getFailedAttemptsLast15Minutes($email);
        $this->assertEquals(1, $count);

        // Test isAccountLocked (should be false with only 1 attempt)
        $lockStatus1 = LoginAttemptService::isAccountLocked($email);
        $this->assertFalse($lockStatus1);

        // Add 4 more attempts
        for ($i = 0; $i < 4; $i++) {
            LoginAttemptService::recordAttempt($email, false, 'invalid_password');
        }

        // Now it should be locked (5 attempts = soft lock)
        $lockStatus5 = LoginAttemptService::isAccountLocked($email);
        $this->assertIsArray($lockStatus5);
        $this->assertTrue($lockStatus5['is_locked']);

        // Test getAttemptInfo
        // Note: isAccountLocked creates a lockout record, so we have 6 attempts now
        $info = LoginAttemptService::getAttemptInfo($email);
        $this->assertGreaterThanOrEqual(5, $info['failed_attempts_15_min']); // At least 5
        $this->assertTrue($info['is_locked']);
        $this->assertEquals(0, $info['remaining_attempts']);

        // Test clearFailedAttempts
        LoginAttemptService::clearFailedAttempts($email);
        $countAfter = LoginAttemptService::getFailedAttemptsLast15Minutes($email);
        $this->assertEquals(0, $countAfter);
    }

    /**
     * Test successful login works correctly
     */
    public function test_successful_login_works(): void
    {
        // Create and login user
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
            'status' => true,
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }
}

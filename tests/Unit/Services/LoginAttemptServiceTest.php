<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Services\LoginAttemptService;
use App\Models\LoginAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginAttemptServiceTest extends TestCase
{
    use RefreshDatabase;

    protected string $email = 'test@example.com';

    // ======================== FAILED ATTEMPT TESTS ========================

    public function test_failed_login_attempt_is_recorded()
    {
        LoginAttemptService::recordFailedAttempt($this->email);

        $this->assertDatabaseHas('login_attempts', [
            'email' => $this->email,
            'attempt_type' => 'failed',
        ]);
    }

    public function test_multiple_failed_attempts_increment_counter()
    {
        LoginAttemptService::recordFailedAttempt($this->email);
        LoginAttemptService::recordFailedAttempt($this->email);
        LoginAttemptService::recordFailedAttempt($this->email);

        $count = LoginAttempt::where('email', $this->email)
            ->where('attempt_type', 'failed')
            ->count();

        $this->assertEquals(3, $count);
    }

    public function test_failed_attempts_reset_after_successful_login()
    {
        LoginAttemptService::recordFailedAttempt($this->email);
        LoginAttemptService::recordFailedAttempt($this->email);

        LoginAttemptService::recordSuccessfulAttempt($this->email);

        $failedAttempts = LoginAttempt::where('email', $this->email)
            ->where('attempt_type', 'failed')
            ->count();

        $this->assertEquals(0, $failedAttempts);
    }

    // ======================== LOCKOUT TESTS ========================

    public function test_account_is_locked_after_max_failed_attempts()
    {
        $maxAttempts = config('security.max_failed_attempts', 5);

        for ($i = 0; $i < $maxAttempts; $i++) {
            LoginAttemptService::recordFailedAttempt($this->email);
        }

        $isLocked = LoginAttemptService::isAccountLocked($this->email);
        $this->assertTrue($isLocked);
    }

    public function test_lockout_is_temporary()
    {
        $maxAttempts = config('security.max_failed_attempts', 5);

        for ($i = 0; $i < $maxAttempts; $i++) {
            LoginAttemptService::recordFailedAttempt($this->email);
        }

        $this->assertTrue(LoginAttemptService::isAccountLocked($this->email));

        // Simular passagem de tempo
        $lockoutDuration = config('security.lockout_duration_minutes', 15) * 60;
        \Carbon\Carbon::setTestNow(now()->addSeconds($lockoutDuration + 1));

        $isLockedAfter = LoginAttemptService::isAccountLocked($this->email);
        $this->assertFalse($isLockedAfter);
    }

    public function test_successful_login_after_unlocking_resets_attempts()
    {
        $maxAttempts = config('security.max_failed_attempts', 5);

        for ($i = 0; $i < $maxAttempts; $i++) {
            LoginAttemptService::recordFailedAttempt($this->email);
        }

        $lockoutDuration = config('security.lockout_duration_minutes', 15) * 60;
        \Carbon\Carbon::setTestNow(now()->addSeconds($lockoutDuration + 1));

        LoginAttemptService::recordSuccessfulAttempt($this->email);

        $failedAttempts = LoginAttempt::where('email', $this->email)
            ->where('attempt_type', 'failed')
            ->count();

        $this->assertEquals(0, $failedAttempts);
    }

    // ======================== SUCCESS ATTEMPT TESTS ========================

    public function test_successful_login_attempt_is_recorded()
    {
        LoginAttemptService::recordSuccessfulAttempt($this->email);

        $this->assertDatabaseHas('login_attempts', [
            'email' => $this->email,
            'attempt_type' => 'successful',
        ]);
    }

    public function test_successful_attempt_clears_previous_failed_attempts()
    {
        LoginAttemptService::recordFailedAttempt($this->email);
        LoginAttemptService::recordFailedAttempt($this->email);
        LoginAttemptService::recordSuccessfulAttempt($this->email);

        $failedAttempts = LoginAttempt::where('email', $this->email)
            ->where('attempt_type', 'failed')
            ->count();

        $this->assertEquals(0, $failedAttempts);
    }

    // ======================== HISTORY TESTS ========================

    public function test_can_retrieve_login_attempts_history()
    {
        LoginAttemptService::recordFailedAttempt($this->email);
        LoginAttemptService::recordFailedAttempt($this->email);
        LoginAttemptService::recordSuccessfulAttempt($this->email);

        $history = LoginAttempt::where('email', $this->email)
            ->orderByDesc('created_at')
            ->get();

        $this->assertGreaterThanOrEqual(3, $history->count());
    }

    public function test_history_is_ordered_by_recent_first()
    {
        LoginAttemptService::recordFailedAttempt($this->email);
        \Carbon\Carbon::setTestNow(now()->addMinute());
        LoginAttemptService::recordSuccessfulAttempt($this->email);

        $history = LoginAttempt::where('email', $this->email)
            ->orderByDesc('created_at')
            ->get();

        $this->assertEquals('successful', $history->first()->attempt_type);
    }

    // ======================== PERMANENT LOCKOUT TESTS ========================

    public function test_permanent_lockout_can_be_set()
    {
        LoginAttemptService::recordFailedAttempt($this->email);
        
        // Criar lockout permanente
        LoginAttempt::create([
            'email' => $this->email,
            'attempt_type' => 'permanent_lockout',
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test Agent',
            'lockout_type' => 'permanent',
        ]);

        $isLocked = LoginAttemptService::isAccountLocked($this->email);
        $this->assertTrue($isLocked);
    }

    public function test_permanent_lockout_never_expires()
    {
        LoginAttempt::create([
            'email' => $this->email,
            'attempt_type' => 'permanent_lockout',
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test Agent',
            'lockout_type' => 'permanent',
        ]);

        // Avançar tempo significativamente
        \Carbon\Carbon::setTestNow(now()->addYears(10));

        $isLocked = LoginAttemptService::isAccountLocked($this->email);
        $this->assertTrue($isLocked);
    }
}

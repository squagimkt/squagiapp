<?php

use App\Services\PasswordResetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('creates and reuses a reset token until near expiry', function () {
    $service = new PasswordResetService();
    $email = 'user@example.com';

    $token1 = $service->createOrReuseToken($email);
    expect($token1)->toBeString()->and(strlen($token1))->toBe(32);

    // Re-run should reuse the same token (since it was just created)
    $token2 = $service->createOrReuseToken($email);
    expect($token2)->toBe($token1);

    // Simulate token close to expiry by backdating created_at to (expire-1) minutes ago
    $expire = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);
    DB::table('password_reset_tokens')->where('email', $email)->update([
        'created_at' => now()->subMinutes($expire - 1),
    ]);

    $token3 = $service->createOrReuseToken($email);
    expect($token3)->not->toBe($token1);
});

it('validates and deletes tokens', function () {
    $service = new PasswordResetService();
    $email = 'user2@example.com';
    $token = $service->createOrReuseToken($email);

    expect($service->validateToken($email, $token))->toBeTrue();
    expect($service->validateToken($email, 'WRONGTOKEN')) ->toBeFalse();

    $service->deleteToken($email);
    expect($service->validateToken($email, $token))->toBeFalse();
});

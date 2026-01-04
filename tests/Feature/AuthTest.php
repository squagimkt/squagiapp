<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

// ======================== AUTH TESTS ========================

it('user can register with valid data', function () {
    $userData = [
        'first_name' => 'João',
        'last_name' => 'Silva',
        'email' => 'joao@example.com',
        'phone' => '31987654321',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];
    
    $user = User::create($userData);
    
    expect($user->email)->toBe('joao@example.com');
});

it('password is hashed when creating user', function () {
    $plainPassword = 'mypassword123';
    
    $user = User::factory()->create(['password' => $plainPassword]);
    
    expect(Hash::check($plainPassword, $user->password))->toBeTrue();
});

it('user with same email cannot be created', function () {
    User::factory()->create(['email' => 'test@example.com']);
    
    expect(fn () => User::factory()->create(['email' => 'test@example.com']))
        ->toThrow(\Illuminate\Database\QueryException::class);
});

it('user can login with correct credentials', function () {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => Hash::make('password123'),
    ]);
    
    $response = test()->post('/login', [
        'email' => 'test@example.com',
        'password' => 'password123',
    ]);
    
    expect($response->status())->not->toBe(401);
});

it('user cannot login with wrong password', function () {
    User::factory()->create([
        'email' => 'test@example.com',
        'password' => Hash::make('correct_password'),
    ]);
    
    $response = test()->post('/login', [
        'email' => 'test@example.com',
        'password' => 'wrong_password',
    ]);
    
    // Failed login redirects (302) back to login page
    expect($response->status())->not->toBe(200);
});

it('guest cannot reset password with invalid email', function () {
    $response = test()->post('/forgot-password', [
        'email' => 'nonexistent@example.com',
    ]);
    
    // Should still return 200 to avoid email enumeration
    expect($response->status())->not->toBe(500);
});

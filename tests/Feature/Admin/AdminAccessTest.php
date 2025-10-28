<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('denies non-admin access to admin area', function () {
    $user = User::factory()->create(['role' => User::ROLE_USER]);
    $resp = test()->actingAs($user)->get(route('admin.users.index'));
    $resp->assertStatus(403);
});

it('allows admin to access admin area', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $resp = test()->actingAs($admin)->get(route('admin.users.index'));
    // Controller returns an Inertia response; we only check HTTP 200
    $resp->assertOk();
});

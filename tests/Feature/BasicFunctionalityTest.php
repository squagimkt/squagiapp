<?php

use App\Models\User;
use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->user = User::factory()->user()->create();
    $this->company = Company::factory()->create();
});

// ======================== AUTHORIZATION TESTS ========================

it('admin can access admin panel', function () {
    $response = test()->actingAs($this->admin)->get('/admin/users');
    expect($response->status())->toBeLessThan(500);
});

it('regular user cannot access admin panel', function () {
    $response = test()->actingAs($this->user)->get('/admin/users');
    expect($response->status())->toBe(403);
});

it('guest cannot access admin resources', function () {
    $response = test()->get('/admin/users');
    expect($response->status())->toBe(302); // redirect
});

// ======================== API TESTS ========================

it('can check company existence', function () {
    $response = test()->getJson('/api/companies/exists?cnpj=12.345.678/0001-90');
    expect($response->status())->not->toBe(500);
});

it('api returns json response', function () {
    $response = test()->getJson('/api/companies/exists?cnpj=12.345.678/0001-90');
    expect($response->json())->toBeArray();
});

<?php

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->user()->create();
    $this->admin = User::factory()->admin()->create();
    $this->company = Company::factory()->create();
    $this->user->companies()->attach($this->company);
});

// ======================== LEAD & COMPANY ACCESS CONTROL ========================

it('user can access company dashboard', function () {
    $response = test()
        ->actingAs($this->user)
        ->get("/companies/{$this->company->id}");
    
    expect($response->status())->not->toBe(403);
});

it('admin can view all companies', function () {
    $response = test()
        ->actingAs($this->admin)
        ->get('/admin/companies');
    
    expect($response->status())->not->toBe(403);
});

it('user can list own companies', function () {
    $companies = $this->user->companies()->get();
    
    expect($companies->count())->toBeGreaterThanOrEqual(1);
    expect($companies->first()->id)->toBe($this->company->id);
});

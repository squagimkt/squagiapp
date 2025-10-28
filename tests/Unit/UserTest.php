<?php

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('appends name accessor as full name', function () {
    $user = User::factory()->create([
        'first_name' => 'Ana',
        'last_name' => 'Silva',
    ]);

    expect($user->name)->toBe('Ana Silva');
});

it('relates users to companies with pivot data', function () {
    $user = User::factory()->create();
    $company = Company::factory()->create();

    $user->companies()->attach($company->id, [
        'role' => 'member',
        'status' => true,
    ]);

    $fresh = $user->fresh('companies');
    expect($fresh->companies)->toHaveCount(1)
    ->and($fresh->companies->first()->pivot->role)->toBe('member')
        ->and((bool) $fresh->companies->first()->pivot->status)->toBeTrue();
});

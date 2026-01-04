<?php

use App\Models\User;
use App\Models\Company;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

// ======================== USER MODEL TESTS ========================

describe('User Model', function () {
    it('can create a user', function () {
        $user = User::factory()->create();
        expect($user->id)->not->toBeNull();
    });

    it('user has correct attributes', function () {
        $user = User::factory()->create([
            'first_name' => 'João',
            'email' => 'joao@example.com',
        ]);
        
        expect($user->first_name)->toBe('João');
        expect($user->email)->toBe('joao@example.com');
    });

    it('password is hashed on creation', function () {
        $plainPassword = 'password123';
        $user = User::factory()->create(['password' => $plainPassword]);
        
        expect(Hash::check($plainPassword, $user->password))->toBeTrue();
    });

    it('user can belong to multiple companies', function () {
        $user = User::factory()->create();
        $companies = Company::factory(3)->create();
        
        $user->companies()->attach($companies);
        
        expect($user->companies()->count())->toBe(3);
    });

    it('admin role is set correctly', function () {
        $admin = User::factory()->admin()->create();
        expect($admin->role)->toBe('admin');
    });

    it('user role is set correctly', function () {
        $user = User::factory()->user()->create();
        expect($user->role)->toBe('user');
    });

    it('email must be unique', function () {
        User::factory()->create(['email' => 'unique@example.com']);
        
        expect(fn () => User::factory()->create(['email' => 'unique@example.com']))
            ->toThrow(\Illuminate\Database\QueryException::class);
    });

    it('phone must be unique', function () {
        User::factory()->create(['phone' => '31987654321']);
        
        expect(fn () => User::factory()->create(['phone' => '31987654321']))
            ->toThrow(\Illuminate\Database\QueryException::class);
    });

    it('status defaults to true', function () {
        $user = User::factory()->create();
        expect($user->status)->toBeTrue();
    });
});

// ======================== COMPANY MODEL TESTS ========================

describe('Company Model', function () {
    it('can create a company', function () {
        $company = Company::factory()->create();
        expect($company->id)->not->toBeNull();
    });

    it('company has correct attributes', function () {
        $company = Company::factory()->create([
            'name' => 'Test Company',
            'email' => 'test@company.com',
        ]);
        
        expect($company->name)->toBe('Test Company');
        expect($company->email)->toBe('test@company.com');
    });

    it('company exists and is valid', function () {
        $company = Company::factory()->create();
        $user = User::factory()->create();
        
        // Attach the user to the company
        $user->companies()->attach($company);
        
        expect($user->companies()->where('company_id', $company->id)->exists())->toBeTrue();
    });

    it('company can have many invoices', function () {
        $company = Company::factory()->create();
        
        Invoice::factory(5)->create(['company_id' => $company->id]);
        
        expect($company->invoices()->count())->toBe(5);
    });
});

// ======================== INVOICE MODEL TESTS ========================

describe('Invoice Model', function () {
    it('can create an invoice', function () {
        $invoice = Invoice::factory()->create();
        expect($invoice->id)->not->toBeNull();
    });

    it('invoice belongs to company', function () {
        $company = Company::factory()->create();
        $invoice = Invoice::factory()->create(['company_id' => $company->id]);
        
        expect($invoice->company()->first()->id)->toBe($company->id);
    });

    it('invoice can transition to different statuses', function () {
        $invoice = Invoice::factory()->create();
        $invoice->update(['status' => 'emitted']);
        $invoice->refresh();
        
        expect($invoice->status)->toBe('emitted');
    });
});

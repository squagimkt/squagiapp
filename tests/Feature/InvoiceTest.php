<?php

use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->user()->create();
    $this->admin = User::factory()->admin()->create();
    $this->company = Company::factory()->create();
    $this->user->companies()->attach($this->company);
});

// ======================== INVOICE CRUD ========================

it('invoice can change status', function () {
    $invoice = Invoice::factory()->create(['company_id' => $this->company->id]);
    
    $invoice->update(['status' => 'Pago']);
    
    expect($invoice->status)->toBe('Pago');
});

it('can list invoices for company', function () {
    $invoice1 = Invoice::factory()->create(['company_id' => $this->company->id]);
    $invoice2 = Invoice::factory()->create(['company_id' => $this->company->id]);
    
    $invoices = Invoice::where('company_id', $this->company->id)->get();
    
    expect($invoices->count())->toBeGreaterThanOrEqual(2);
});

it('invoices are filtered by company', function () {
    $company2 = Company::factory()->create();
    $invoice1 = Invoice::factory()->create(['company_id' => $this->company->id]);
    $invoice2 = Invoice::factory()->create(['company_id' => $company2->id]);
    
    $invoices = Invoice::where('company_id', $this->company->id)->get();
    
    expect($invoices->count())->toBe(1);
    expect($invoices->first()->id)->toBe($invoice1->id);
});

it('can update invoice total', function () {
    $invoice = Invoice::factory()->create(['company_id' => $this->company->id, 'total' => 1000]);
    
    $invoice->update(['total' => 2000]);
    
    expect($invoice->total)->toBe(2000);
});

it('invoice belongs to company', function () {
    $invoice = Invoice::factory()->create(['company_id' => $this->company->id]);
    
    expect($invoice->company->id)->toBe($this->company->id);
});

it('invoice has items relationship', function () {
    $invoice = Invoice::factory()->create(['company_id' => $this->company->id]);
    
    expect($invoice->items())->not->toBeNull();
});

it('invoice has payments relationship', function () {
    $invoice = Invoice::factory()->create(['company_id' => $this->company->id]);
    
    expect($invoice->payments())->not->toBeNull();
});

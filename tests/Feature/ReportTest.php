<?php

use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->user()->create();
    $this->company = Company::factory()->create();
    $this->user->companies()->attach($this->company);
});

// ======================== REPORTING & ANALYTICS ========================

it('can retrieve company invoices', function () {
    $invoice1 = Invoice::factory()->create(['company_id' => $this->company->id]);
    $invoice2 = Invoice::factory()->create(['company_id' => $this->company->id]);
    
    $invoices = Invoice::where('company_id', $this->company->id)->get();
    
    expect($invoices->count())->toBeGreaterThanOrEqual(2);
});

it('can filter invoices by month', function () {
    $currentMonth = now()->startOfMonth();
    
    $invoice = Invoice::factory()->create([
        'company_id' => $this->company->id,
        'date' => $currentMonth->toDateString(),
    ]);
    
    $invoices = Invoice::where('company_id', $this->company->id)
        ->whereYear('date', $currentMonth->year)
        ->whereMonth('date', $currentMonth->month)
        ->get();
    
    expect($invoices->count())->toBeGreaterThanOrEqual(1);
});

it('can get invoice count by status', function () {
    Invoice::factory(3)->create([
        'company_id' => $this->company->id,
        'status' => 'Pendente',
    ]);
    
    $count = Invoice::where('company_id', $this->company->id)
        ->where('status', 'Pendente')
        ->count();
    
    expect($count)->toBe(3);
});

<?php

use App\Http\Controllers\Admin\InvoiceAsaasController;
use App\Http\Controllers\Public\EstimateController;
use Illuminate\Support\Facades\Route;

// Rota do Webhook Asaas. URL final: /api/webhooks/asaas
Route::post('/webhooks/asaas', [InvoiceAsaasController::class, 'webhook'])
    ->middleware('throttle.webhook')
    ->name('api.webhooks.asaas');

// Check if company exists by data
Route::post('/companies/check-exists', [EstimateController::class, 'checkCompanyExists'])->name('api.companies.check-exists');

// Check if lead data already exists (email/phone in users or companies)
Route::post('/leads/check-exists', [EstimateController::class, 'checkLeadExists'])->name('api.leads.check-exists');
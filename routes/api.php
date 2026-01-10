<?php

use App\Http\Controllers\Admin\InvoiceAsaasController;
use App\Http\Controllers\Admin\SafeInvoiceController;
use App\Http\Controllers\Api\FinancialStatementController;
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

// ========== ROTAS DE CRIAÇÃO SEGURA DE INVOICES ==========
Route::prefix('invoices')->middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    // Criação síncrona (processamento imediato)
    Route::post('/sync', [SafeInvoiceController::class, 'storeSync'])
        ->name('api.invoice.store-sync');

    // Criação assíncrona (enfileirada)
    Route::post('/async', [SafeInvoiceController::class, 'storeAsync'])
        ->name('api.invoice.store-async');

    // Verificar status de criação (para polling)
    Route::get('/status/{idempotencyKey}', [SafeInvoiceController::class, 'checkStatus'])
        ->name('api.invoice.status');

    // Retentar criação com novo idempotency_key
    Route::post('/retry', [SafeInvoiceController::class, 'retryCreate'])
        ->name('api.invoice.retry');
});

// ========== ROTAS FINANCEIRAS ==========
// Usa auth:sanctum para aceitar tokens Bearer corretamente
Route::middleware('auth:sanctum')->prefix('financial')->group(function () {
    // Extrato financeiro (faturas pagas + despesas pagas)
    Route::get('/statement', [FinancialStatementController::class, 'statement'])
        ->name('api.financial.statement');
});

// ========== ROTA DE DIAGNÓSTICO ==========
Route::get('/test', function () {
    return response()->json([
        'message' => 'API routes are loaded',
        'timestamp' => now(),
    ]);
})->name('api.test');

Route::get('/debug/routes', function () {
    return response()->json([
        'message' => 'Routes are loaded',
        'financial_statement_route' => route('api.financial.statement'),
    ]);
})->name('api.debug.routes');

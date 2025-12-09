<?php

use App\Http\Controllers\Admin\InvoiceAsaasController;
use Illuminate\Support\Facades\Route;

// Rota do Webhook Asaas. URL final: /api/webhooks/asaas
Route::post('/webhooks/asaas', [InvoiceAsaasController::class, 'webhook'])->name('api.webhooks.asaas');
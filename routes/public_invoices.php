<?php

use Illuminate\Support\Facades\Route;

// Public invoice viewing / payment (by hash)
Route::get('/invoice/{hash}', [\App\Http\Controllers\Public\InvoiceController::class, 'show'])->name('public.invoices.show');
Route::post('/invoice/{hash}/pay', [\App\Http\Controllers\Public\InvoiceController::class, 'pay'])->name('public.invoices.pay');

// Public estimate endpoints
Route::get('/estimates/{hash}', [\App\Http\Controllers\Public\EstimateController::class, 'show'])->name('public.estimates.show');
Route::post('/estimates/{hash}/accept', [\App\Http\Controllers\Public\EstimateController::class, 'accept'])->name('public.estimates.accept');

// NOTE: route '/api/invoices/{invoiceId}/hash' is registered in routes/web.php to keep routes centralized.

<?php

use Illuminate\Support\Facades\Route;

// Public invoice viewing / payment (by hash)
Route::get('/invoice/{hash}', [\App\Http\Controllers\Public\InvoiceController::class, 'show'])->name('public.invoices.show');
Route::post('/invoice/{hash}/pay', [\App\Http\Controllers\Public\InvoiceController::class, 'pay'])->name('public.invoices.pay');

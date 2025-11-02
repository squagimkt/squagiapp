<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Invoice;

class InvoiceController extends Controller
{
    // Show public invoice page by hash
    public function show($hash)
    {
        $invoice = Invoice::where('hash', $hash)->with(['items','payments','company','clientCompany'])->firstOrFail();
        return Inertia::render('public/InvoicePay', ['invoice' => $invoice]);
    }

    // Endpoint to start a payment (stub)
    public function pay(Request $request, $hash)
    {
        $invoice = Invoice::where('hash', $hash)->firstOrFail();
        // Here we would validate allowed_payment_modes and initiate gateway
        return response()->json(['success' => true, 'message' => 'Pagamento iniciado (stub)']);
    }
}

<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Estimate;

class EstimateController extends Controller
{
    // Show public estimate page by hash (reusing Invoice public view for layout parity)
    public function show($hash)
    {
        $estimate = Estimate::where('hash', $hash)->with(['items','company'])->firstOrFail();
        // Render the same Inertia page used for invoices so layout matches
        return Inertia::render('public/InvoicePay', ['invoice' => $estimate]);
    }
}

<?php

namespace App\Events;

use App\Models\InvoicePayment;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class InvoicePaymentCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public InvoicePayment $invoicePayment
    ) {
    }
}

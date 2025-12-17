<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasActivityLogging;

class InvoicePayment extends Model
{
    use HasFactory, HasActivityLogging;

    protected $fillable = [
        'invoice_id','payer_company_id','payer_user_id','value','paymentmode','paymentmethod',
        'date','daterecorded','transactionid','note'
    ];

    protected $casts = [
        'date' => 'datetime',
        'daterecorded' => 'datetime',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function payerCompany()
    {
        return $this->belongsTo(Company::class, 'payer_company_id');
    }

    public function payerUser()
    {
        return $this->belongsTo(User::class, 'payer_user_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Asaas extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'company_id',
        'lead_id',
        'asaas_payment_id',
        'asaas_qrcode_id',
        'asaas_customer_id',
        'asaas_invoice_url',
        'external_reference',
        'status',
        'payload',
        'qrcode_payload',
        'qrcode_image',
        'link_expires_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'link_expires_at' => 'datetime',
    ];

    /**
     * Relacionamento com Invoice
     */
    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * Relacionamento com Company
     */
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Relacionamento com Lead
     */
    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }
}

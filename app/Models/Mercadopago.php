<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mercadopago extends Model
{
    use HasFactory;

    protected $table = 'mercadopago';

    protected $fillable = [
        'invoice_id',
        'company_id',
        'lead_id',
        'preference_id',
        'payment_id',
        'payment_link',
        'external_reference',
        'qr_code',
        'qr_code_url',
        'order_id',
        'status',
        'payload',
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

    /**
     * Get payment status from Mercado Pago
     */
    public static function paymentStatusMap(): array
    {
        return [
            'pending' => 'pending',
            'approved' => 'paid',
            'authorized' => 'pending',
            'in_process' => 'pending',
            'in_mediation' => 'pending',
            'rejected' => 'failed',
            'cancelled' => 'cancelled',
            'refunded' => 'refunded',
            'charge_back' => 'chargeback',
        ];
    }
}

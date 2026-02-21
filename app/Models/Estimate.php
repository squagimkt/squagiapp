<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasActivityLogging;
use App\Traits\DispatchesWebhookEvents;

class Estimate extends Model
{
    use HasFactory, HasActivityLogging, DispatchesWebhookEvents;

    protected $fillable = [
        'type', 'company_id', 'lead_id', 'user_company_id', 'hash', 'date', 'duedate', 'taxa_id',
        'subtotal', 'total_tax', 'discount', 'total', 'status', 'admin_note', 'client_note',
        'is_recurring', 'recurrence_period', 'infinite_recurrence', 'total_cycles', 
        'discount_type', 'discount_value', 'coupon_id', 'collaborator_id', 'user_id', 'invoice_id'
    ];

    protected $casts = [
        'date' => 'date',
        'duedate' => 'date',
    ];

    /**
     * Boot method to normalize status to English before saving
     * Previne que valores em português sejam salvos no banco
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            // Mapeamento de português para English
            $statusMap = [
                'pendente' => 'pending',
                'aceito' => 'accepted',
                'recusado' => 'rejected',
                'expirado' => 'expired',
                'cancelado' => 'canceled',
                'enviado' => 'sent',
                'faturado' => 'invoiced',
            ];

            // Se o status está em português, converter para inglês
            if (isset($model->status) && array_key_exists(strtolower($model->status), $statusMap)) {
                $model->status = $statusMap[strtolower($model->status)];
            }
        });
    }

    /**
     * Items associated with this estimate (re-using InvoiceItem via proposal_id)
     */
    public function items()
    {
        return $this->hasMany(\App\Models\InvoiceItem::class, 'proposal_id');
    }

    /**
     * Estimate items relationship
     */
    public function estimateItems()
    {
        return $this->hasMany(\App\Models\EstimateItem::class);
    }

    /**
     * Company relationship
     */
    public function company()
    {
        return $this->belongsTo(\App\Models\Company::class);
    }

    /**
     * Lead relationship
     */
    public function lead()
    {
        return $this->belongsTo(\App\Models\Lead::class);
    }

    /**
     * Invoice relationship (fatura criada a partir deste orçamento)
     */
    public function invoice()
    {
        return $this->belongsTo(\App\Models\Invoice::class);
    }

    /**
     * User relationship (vendedor/collaborator)
     */
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /**
     * Append estimateItems to the array representation
     */
    public function toArray()
    {
        $array = parent::toArray();
        
        // Ensure estimateItems are included
        if ($this->relationLoaded('estimateItems')) {
            $array['estimateItems'] = $this->estimateItems->toArray();
            $array['estimate_items'] = $this->estimateItems->toArray();
        }
        
        return $array;
    }
}

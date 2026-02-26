<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Lead;
use App\Enums\StatusEnum;
use App\Traits\HasActivityLogging;
use App\Traits\DispatchesWebhookEvents;
use Illuminate\Support\Str;

class Invoice extends Model
{
    use HasFactory, HasActivityLogging, DispatchesWebhookEvents;

    protected $fillable = [
        'type',
        'company_id',
        'user_company_id',
        'lead_id',
        'hash',
        'date',
        'duedate',
        'date_payment',
        'coupon_id',
        'taxa_id',
        'subtotal',
        'total_tax',
        'coupon_discount',
        'total',
        'value',
        'status',
        'addedfrom',
        'allowed_payment_modes',
        'clientnote',
        'adminnote',
        'collaborator_id',
        'discount',
        'discount_type',
        'infinite_recurrence',
        'recurrence_period',
        'total_cycles',
        'parent_invoice_id',
        'is_recurring',
        'cycle_number',
        'service_id',
        'idempotency_key',
        'idempotency_lock_at',
    ];

    protected $casts = [
        'allowed_payment_modes' => 'array',
        'date' => 'date',
        'duedate' => 'date',
        'date_payment' => 'date',
        'infinite_recurrence' => 'boolean',
        'is_recurring' => 'boolean',
        'total_cycles' => 'integer',
        'cycle_number' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();

        // Gerar hash automaticamente se não estiver preenchido
        static::creating(function ($model) {
            if (empty($model->hash)) {
                $model->hash = Str::random(40);
            }
        });

        // Ao deletar fatura
        static::deleting(function ($invoice) {
            // Se tem serviço vinculado
            if ($invoice->service_id) {
                $service = Service::find($invoice->service_id);
                if ($service) {
                    // Cancela o serviço
                    $service->update([
                        'status' => 'canceled',
                        'invoice_id' => null,
                    ]);
                }
            }
        });
    }

    /**
     * Get the route key for the model.
     * Define que o parâmetro {invoice} na rota deve usar a coluna 'hash' ou 'uuid'
     */

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments()
    {
        return $this->hasMany(InvoicePayment::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function clientCompany()
    {
        return $this->belongsTo(Company::class, 'user_company_id');
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    public function collaborator()
    {
        return $this->belongsTo(User::class, 'collaborator_id');
    }

    /**
     * User relationship (vendedor/agent) - uses collaborator_id column
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'collaborator_id');
    }

    /**
     * Estimate relationship (orçamento que originou a fatura)
     */
    public function estimate()
    {
        return $this->hasOne(Estimate::class, 'invoice_id', 'id');
    }

    /**
     * Relacionamento com Asaas
     */
    public function asaas()
    {
        return $this->hasMany(Asaas::class);
    }

    /**
     * Relacionamento com Mercado Pago
     */
    public function mercadopago()
    {
        return $this->hasMany(Mercadopago::class);
    }

    /**
     * Service relationship (serviço vinculado à fatura 50/50)
     */
    public function service()
    {
        return $this->hasOne(Service::class, 'invoice_id'); // Service.invoice_id aponta para Invoice.id
    }

    /**
     * Relacionamento com a fatura pai (recorrência)
     */
    public function parentInvoice()
    {
        return $this->belongsTo(Invoice::class, 'parent_invoice_id');
    }

    /**
     * Relacionamento com faturas filhas (recorrência)
     */
    public function childInvoices()
    {
        return $this->hasMany(Invoice::class, 'parent_invoice_id');
    }

    /**
     * Scope para faturas 50/50
     */
    public function scope50x50($query)
    {
        return $query->where('type', '50/50');
    }

    /**
     * Scope para faturas recorrentes
     */
    public function scopeRecurring($query)
    {
        return $query->where('infinite_recurrence', true)
            ->orWhereNotNull('recurrence_period');
    }

    /**
     * Scope para faturas mestras (sem pai)
     */
    public function scopeMaster($query)
    {
        return $query->whereNull('parent_invoice_id');
    }

    /**
     * Accessor para calcular o valor total pago
     */
    public function getPaidAmountAttribute()
    {
        return $this->payments()->sum('value') ?? 0;
    }

    /**
     * Accessor para calcular o saldo devedor
     */
    public function getBalanceAmountAttribute()
    {
        return $this->total - $this->paid_amount;
    }

    /**
     * Verifica se a fatura pode receber pagamentos
     */
    public function canReceivePayments(): bool
    {
        $status = strtolower($this->status);
        return in_array($status, [StatusEnum::INVOICE_PENDING]) && $this->balance_amount > 0;
    }

    /**
     * Verify that invoice has at least company_id or lead_id
     * Throws exception if both are null
     * 
     * @throws \Exception
     */
    public function validateHasCustomer(): bool
    {
        if (!$this->company_id && !$this->lead_id) {
            throw new \Exception('Fatura deve ter uma empresa ou lead vinculado');
        }
        return true;
    }

    /**
     * Cria uma fatura filha se não existir e for do tipo 50/50
     * Para faturas 50/50, apenas 1 filha é permitida
     * A filha terá vencimento com D+7 da data de hoje
     * 
     * @return Invoice|null
     */
    public function createChildInvoiceIfNeeded()
    {
        // Verifica se é uma fatura 50/50
        if ($this->type !== '50/50') {
            return null;
        }

        // Verifica se já existe uma filha
        $hasChild = $this->childInvoices()->exists();
        if ($hasChild) {
            return null;
        }

        // Cria a fatura filha com vencimento D+7 e status PENDENTE
        $childInvoice = new Invoice([
            'type' => $this->type,
            'company_id' => $this->company_id,
            'user_company_id' => $this->user_company_id,
            'lead_id' => $this->lead_id,
            'date' => now(),
            'duedate' => now()->addDays(7),
            'subtotal' => $this->subtotal,
            'total_tax' => $this->total_tax,
            'coupon_discount' => $this->coupon_discount,
            'total' => $this->total,
            'value' => $this->value,
            'status' => 'pending', // Status PENDENTE para fatura nova
            'addedfrom' => $this->addedfrom,
            'allowed_payment_modes' => $this->allowed_payment_modes,
            'clientnote' => $this->clientnote,
            'adminnote' => $this->adminnote,
            'collaborator_id' => $this->collaborator_id,
            'discount' => $this->discount,
            'discount_type' => $this->discount_type,
            'parent_invoice_id' => $this->id, // Define a fatura pai
            'is_recurring' => false,
            'cycle_number' => 2, // Segunda fatura (filho)
        ]);

        $childInvoice->save();

        // Copiar itens da fatura pai para a filha
        $items = $this->items()->get();
        foreach ($items as $item) {
            $childInvoice->items()->create([
                'name' => $item->name,
                'description' => $item->description,
                'unit' => $item->unit,
                'value' => $item->value,
                'tax_id' => $item->tax_id, // tax_id é um array
                'item_order' => $item->item_order,
            ]);
        }

        \Log::info('Child invoice created for 50/50 service', [
            'parent_invoice_id' => $this->id,
            'child_invoice_id' => $childInvoice->id,
            'duedate' => $childInvoice->duedate,
            'status' => $childInvoice->status,
            'items_copied' => $childInvoice->items()->count(),
        ]);

        return $childInvoice;
    }
}

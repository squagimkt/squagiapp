<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'proposal_id',
        'name',
        'description',
        'unit',
        'value',
        'tax_id',
        'item_order'
    ];

    protected $casts = [
        'unit' => 'decimal:2',
        'value' => 'decimal:2',
        'tax_id' => 'array', // Cast para array automaticamente
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    // Relacionamento para buscar as taxas
    public function taxes()
    {
        if (!$this->tax_id || !is_array($this->tax_id)) {
            return collect([]);
        }
        
        return \App\Models\Taxa::whereIn('id', $this->tax_id)->get();
    }

    // Calcula o subtotal do item
    public function getSubtotalAttribute()
    {
        return $this->unit * $this->value;
    }

    // Calcula o total de impostos do item
    public function getTaxAmountAttribute()
    {
        $subtotal = $this->subtotal;
        $taxAmount = 0;

        foreach ($this->taxes() as $tax) {
            if ($tax->type === 'percent') {
                $taxAmount += $subtotal * ($tax->value / 100);
            } elseif ($tax->type === 'fixed') {
                $taxAmount += $tax->value;
            }
        }

        return $taxAmount;
    }

    // Total do item (subtotal + impostos)
    public function getTotalAttribute()
    {
        return $this->subtotal + $this->tax_amount;
    }
}

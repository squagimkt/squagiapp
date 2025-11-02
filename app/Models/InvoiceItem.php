<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id','proposal_id','name','description','unit','qty','unit_value','tax_id','tax2_id','item_order'
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}

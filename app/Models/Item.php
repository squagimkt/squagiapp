<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasActivityLogging;

class Item extends Model
{
    use HasFactory, HasActivityLogging;

    protected $fillable = ['group_invoice_id','name','description','unit','value','item_order','active','idempotency_key','idempotency_lock_at'];

    public function group()
    {
        return $this->belongsTo(GroupInvoice::class, 'group_invoice_id');
    }
}

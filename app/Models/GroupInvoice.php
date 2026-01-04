<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GroupInvoice extends Model
{
    use HasFactory;

    protected $table = 'items_categories';
    protected $fillable = ['name', 'description', 'idempotency_key', 'idempotency_lock_at'];

    public function items()
    {
        return $this->hasMany(Item::class, 'group_invoice_id');
    }
}

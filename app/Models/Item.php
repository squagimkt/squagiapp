<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasFactory;

    protected $fillable = ['group_invoice_id','name','description','unit','value','item_order','active'];

    public function group()
    {
        return $this->belongsTo(GroupInvoice::class, 'group_invoice_id');
    }
}

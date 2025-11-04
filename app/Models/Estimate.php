<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Estimate extends Model
{
    use HasFactory;

    protected $fillable = [
        'type', 'company_id', 'user_company_id', 'hash', 'date', 'expiry_date', 'taxa_id',
        'subtotal', 'total_tax', 'discount', 'total', 'status', 'admin_note', 'client_note'
    ];
}

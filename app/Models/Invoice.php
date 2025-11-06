<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'type', 'company_id', 'user_company_id', 'hash', 'date', 'duedate', 'date_payment',
        'coupon_id', 'taxa_id', 'subtotal', 'total_tax', 'coupon_discount', 'total', 'value',
        'status', 'addedfrom', 'allowed_payment_modes', 'clientnote', 'adminnote', 'collaborator_id',
        'discount', 'discount_type'
    ];

    protected $casts = [
        'allowed_payment_modes' => 'array',
        'date' => 'date',
        'duedate' => 'date',
        'date_payment' => 'date',
    ];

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

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    public function collaborator()
    {
        return $this->belongsTo(User::class, 'collaborator_id');
    }
}

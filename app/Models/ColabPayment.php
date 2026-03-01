<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ColabPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'service_id',
        'expense_id',
        'value',
        'status',
    ];

    protected $casts = [
        'value' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function expense()
    {
        return $this->belongsTo(Expense::class);
    }

    public function expenseColabPayment()
    {
        return $this->hasOne(ExpenseColabPayment::class);
    }
}
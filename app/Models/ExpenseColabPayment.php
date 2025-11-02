<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExpenseColabPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'expense_id',
        'colab_payment_id',
    ];

    public function expense()
    {
        return $this->belongsTo(Expense::class);
    }

    public function colabPayment()
    {
        return $this->belongsTo(ColabPayment::class);
    }
}
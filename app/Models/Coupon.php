<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasActivityLogging;

class Coupon extends Model
{
    use HasFactory, HasActivityLogging;

    protected $fillable = ['code','type','value','description','max_uses','max_uses_per_company','start_date','end_date','active','idempotency_key','idempotency_lock_at'];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'active' => 'boolean',
    ];
}

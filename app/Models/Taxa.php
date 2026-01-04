<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Taxa extends Model
{
    use HasFactory;

    protected $table = 'taxa';
    protected $fillable = ['title','type','value','idempotency_key','idempotency_lock_at'];
}

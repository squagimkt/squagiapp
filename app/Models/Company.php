<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'document',
        'email',
        'phone',
        'website',
        'nicho',
        'country',
        'state',
        'city',
        'status',
    ];

    protected $casts = [
        'status' => 'integer',
    ];
}

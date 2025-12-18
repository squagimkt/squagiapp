<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Webhook extends Model
{
    protected $fillable = [
        'url',
        'status',
        'events',
        'retry_count',
        'last_triggered_at'
    ];

    protected $casts = [
        'last_triggered_at' => 'datetime',
        'events' => 'array'
    ];
}

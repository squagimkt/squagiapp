<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceArtModel extends Model
{
    use HasFactory;

    protected $table = 'service_art_models';
    protected $fillable = ['title', 'unit', 'width', 'height', 'idempotency_key', 'idempotency_lock_at'];
}

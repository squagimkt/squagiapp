<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\HasActivityLogging;

class LeadStage extends Model
{
    use HasFactory, HasActivityLogging;

    protected $fillable = [
        'name','position','idempotency_key','idempotency_lock_at'
    ];

    public function leads()
    {
        return $this->hasMany(Lead::class, 'stage_id');
    }
}
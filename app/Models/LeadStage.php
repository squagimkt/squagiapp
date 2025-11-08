<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LeadStage extends Model
{
    use HasFactory;

    protected $fillable = [
        'name','position'
    ];

    public function leads()
    {
        return $this->hasMany(Lead::class, 'stage_id');
    }
}
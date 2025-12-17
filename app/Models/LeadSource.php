<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Lead;
use App\Traits\HasActivityLogging;

class LeadSource extends Model
{
    use HasFactory, HasActivityLogging;

    protected $fillable = [
        'name','position'
    ];

    public function leads()
    {
        return $this->hasMany(Lead::class, 'source_id');
    }
}

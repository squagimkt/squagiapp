<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySocial extends Model
{
    protected $fillable = [
        'company_id',
        'facebook',
        'instagram',
        'youtube',
        'tiktok',
        'telegram',
        'linkedin',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}

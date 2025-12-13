<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Lead extends Model
{
    use HasFactory;

    protected $fillable = [
        'first_name','last_name','email','whatsapp','stage_id','source_id','notes',
        'user_id','company_id','full_data_filled','accepted_at','converted_to_customer'
    ];

    protected $casts = [
        'full_data_filled' => 'boolean',
        'converted_to_customer' => 'boolean',
        'accepted_at' => 'datetime',
    ];

    public function stage()
    {
        return $this->belongsTo(LeadStage::class, 'stage_id');
    }

    public function source()
    {
        return $this->belongsTo(LeadSource::class, 'source_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function estimates()
    {
        return $this->hasMany(Estimate::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim(($this->first_name ?? '').' '.($this->last_name ?? ''));
    }
}
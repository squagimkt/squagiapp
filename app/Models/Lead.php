<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\HasActivityLogging;

class Lead extends Model
{
    use HasFactory, HasActivityLogging;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'stage_id',
        'source_id',
        'company_id',
        'company_name',
        'company_document',
        'company_email',
        'company_phone',
        'company_niche',
        'company_country',
        'company_state',
        'company_city',
        'full_data_filled',
        'accepted_at',
        'lead_cost',
    ];

    protected $casts = [
        'full_data_filled' => 'boolean',
        'accepted_at' => 'datetime',
        'lead_cost' => 'decimal:2',
    ];

    public function stage()
    {
        return $this->belongsTo(LeadStage::class, 'stage_id');
    }

    public function source()
    {
        return $this->belongsTo(LeadSource::class, 'source_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function estimates()
    {
        return $this->hasMany(Estimate::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function reminders()
    {
        return $this->hasMany(Reminder::class);
    }

    public function notes()
    {
        return $this->hasMany(Note::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim(($this->first_name ?? '').' '.($this->last_name ?? ''));
    }
}
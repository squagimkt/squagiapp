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
        'converted',
        'lead_cost',
    ];

    protected $casts = [
        'converted' => 'boolean',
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

    /**
     * Check if this lead is converted
     * A lead is marked as converted when it has company_id and at least one paid invoice
     */
    public function isConverted(): bool
    {
        return (bool) $this->converted;
    }

    /**
     * Check if conversion criteria are met (for potential conversion)
     * Used by service to validate if lead can be converted
     */
    public function meetsConversionCriteria(): bool
    {
        if (!$this->company_id) {
            return false;
        }

        $paidInvoiceCount = $this->invoices()
            ->where('status', 'paid')
            ->count();

        return $paidInvoiceCount > 0;
    }
}
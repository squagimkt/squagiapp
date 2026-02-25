<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Collection;
use App\Traits\HasActivityLogging;

class Company extends Model
{
    use HasFactory, HasActivityLogging;

    protected $fillable = [
        'name',
        'document',
        'email',
        'phone',
        'website',
        'niche',
        'country',
        'state',
        'city',
        'status',
        'lead_id',
        'idempotency_key',
        'idempotency_lock_at',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    /**
     * Get all expenses for this company
     * 
     * @return HasMany
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * Get all invoices for this company
     * 
     * @return HasMany
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Get all estimates for this company
     * 
     * @return HasMany
     */
    public function estimates(): HasMany
    {
        return $this->hasMany(\App\Models\Estimate::class);
    }

    /**
     * Get all users associated with this company
     * 
     * @return HasMany
     */
    public function users(): HasMany
    {
        return $this->hasMany(CompanyUser::class)->with('user');
    }

    /**
     * Get users through CompanyUser relationship
     * 
     * @return Collection
     */
    public function getUsersAttribute(): Collection
    {
        return $this->users()->get()->pluck('user');
    }

    /**
     * Get all asaas payments for this company
     * 
     * @return HasMany
     */
    public function asaasPayments(): HasMany
    {
        return $this->hasMany(Asaas::class);
    }

    /**
     * Get all reminders for this company
     * 
     * @return HasMany
     */
    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    /**
     * Get all notes for this company
     * 
     * @return HasMany
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    /**
     * Get all keys (credentials) for this company
     * 
     * @return HasMany
     */
    public function keys(): HasMany
    {
        return $this->hasMany(CompanyKey::class);
    }

    /**
     * Get the logo for this company
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function logo(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CompanyLogo::class);
    }

    /**
     * Get the logotipos (logos) for this company
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function logotipos(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CompanyLogo::class);
    }

    /**
     * Get all social media links for this company
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function socials(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CompanySocial::class);
    }

    /**
     * Get all colors for this company
     * 
     * @return HasMany
     */
    public function colors(): HasMany
    {
        return $this->hasMany(CompanyColor::class);
    }

    /**
     * Get all fonts for this company
     * 
     * @return HasMany
     */
    public function fonts(): HasMany
    {
        return $this->hasMany(CompanyFont::class);
    }

    /**
     * Get all competitors for this company
     * 
     * @return HasMany
     */
    public function competitors(): HasMany
    {
        return $this->hasMany(CompanyCompetitor::class);
    }

    /**
     * Get the site information for this company
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function site(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CompanySite::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasActivityLogging;

class Service extends Model
{
    use HasFactory, HasActivityLogging;

    protected $fillable = [
        'company_id',
        'collaborator_id',
        'user_id',
        'type',
        'status',
        'credits_spent',
        'completed_at',
        'term',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
        'term' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the company that requested the service
     */
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the collaborator assigned to the service
     */
    public function collaborator()
    {
        return $this->belongsTo(User::class, 'collaborator_id');
    }

    /**
     * Get the user who created the service
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the logo details if type is 'logo'
     */
    public function logoDetails()
    {
        return $this->hasOne(ServiceLogo::class, 'service_id');
    }

    /**
     * Get all work sessions for this service
     */
    public function workSessions()
    {
        return $this->hasMany(ServiceWorkSession::class, 'service_id');
    }

    /**
     * Get all comments for this service (ordered by oldest first)
     */
    public function comments()
    {
        return $this->hasMany(ServiceComment::class, 'service_id')->orderBy('created_at', 'asc');
    }

    /**
     * Scope to filter by status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to filter by type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope to filter by company
     */
    public function scopeByCompany($query, $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Calculate the deadline term based on logo service type
     * development = D+7 days
     * vectorization = D+2 days
     */
    public function calculateTerm()
    {
        $logoType = strtolower($this->logoDetails?->type);
        
        $days = match($logoType) {
            'development' => 7,      // D+7 para Desenvolvimento de logo
            'vectorization' => 2,    // D+2 para Vetorização
            default => 0,
        };

        return now()->addDays($days);
    }

    /**
     * Get the term formatted as "D+X" pattern
     */
    public function getTermDaysAttribute()
    {
        if (!$this->term) {
            return null;
        }

        $days = now()->diffInDays($this->term, absolute: true);
        return 'D+' . $days;
    }
}

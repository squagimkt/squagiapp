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
    ];

    protected $casts = [
        'completed_at' => 'datetime',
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
}

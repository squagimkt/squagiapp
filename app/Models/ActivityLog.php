<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'user_type',
        'user_name',
        'company_id',
        'action',
        'model_type',
        'model_id',
        'category',
        'description',
        'ip_address',
        'user_agent',
        'related_id',
        'related_type',
        'related_model_type',
        'related_model_id',
    ];

    protected $appends = ['meta_array', 'changes_array'];

    // Disable updated_at since migration only has created_at
    const UPDATED_AT = null;

    // Relacionamentos
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function changes(): HasMany
    {
        return $this->hasMany(ActivityLogChange::class);
    }

    public function meta(): HasMany
    {
        return $this->hasMany(ActivityLogMeta::class);
    }

    // Scopes
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByCompany($query, $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeByAction($query, $action)
    {
        return $query->where('action', $action);
    }

    public function scopeByModel($query, $modelType)
    {
        return $query->where('model_type', $modelType);
    }

    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    public function scopeByUserType($query, $userType)
    {
        return $query->where('user_type', $userType);
    }

    public function scopeRecent($query, $days = 7)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    // Accessors to ensure proper serialization for Inertia
    public function getMetaArrayAttribute()
    {
        return $this->meta()->get()->toArray();
    }

    public function getChangesArrayAttribute()
    {
        return $this->changes()->get()->toArray();
    }
}

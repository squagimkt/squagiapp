<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\HasActivityLogging;

class ExpenseCategory extends Model
{
    use HasFactory, HasActivityLogging;

    protected $fillable = [
        'name',
        'description',
        'category_id',
        'idempotency_key',
        'idempotency_lock_at',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(ExpenseCategory::class, 'category_id');
    }

    public function scopeRoots($query)
    {
        return $query->whereNull('category_id');
    }
}

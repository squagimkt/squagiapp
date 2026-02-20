<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasActivityLogging;

class CompanyCompetitor extends Model
{
    use HasFactory, HasActivityLogging;

    protected $fillable = [
        'company_id',
        'name',
        'site',
        'instagram',
        'youtube',
        'tiktok',
    ];

    /**
     * Get the company that owns this competitor
     *
     * @return BelongsTo
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}

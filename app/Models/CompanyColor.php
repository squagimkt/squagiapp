<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasActivityLogging;

class CompanyColor extends Model
{
    use HasFactory, HasActivityLogging;

    protected $fillable = [
        'company_id',
        'color_code',
        'order',
    ];

    /**
     * Get the company that owns this color
     *
     * @return BelongsTo
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}

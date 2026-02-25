<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyLogo extends Model
{
    use HasFactory;

    protected $table = 'company_logotipos';

    protected $fillable = [
        'company_id',
        'favicon',
        'colored',
        'white',
        'black_white',
        'brand_identity',
        'vectorized',
        'logo_file',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the company that owns this logo
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}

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
        'colorida',
        'branca',
        'preto_branco',
        'identidade_logo',
        'vetorizada',
        'arquivo_logo',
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

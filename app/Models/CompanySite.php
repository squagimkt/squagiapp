<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySite extends Model
{
    protected $fillable = [
        'company_id',
        'hospedagem',
        'hospedagem_status',
        'dominio',
        'dominio_status',
        'desenvolvido_pela_squagi',
    ];

    protected $casts = [
        'hospedagem_status' => 'boolean',
        'desenvolvido_pela_squagi' => 'boolean',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EstimateItem extends Model
{
    protected $table = 'estimate_items';

    protected $fillable = [
        'estimate_id',
        'name',
        'description',
        'unit',
        'value',
        'tax_id',
        'tax2_id',
        'item_order',
    ];

    protected $casts = [
        'unit' => 'float',
        'value' => 'float',
    ];

    public function estimate(): BelongsTo
    {
        return $this->belongsTo(Estimate::class);
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(Taxa::class, 'tax_id');
    }

    public function tax2(): BelongsTo
    {
        return $this->belongsTo(Taxa::class, 'tax2_id');
    }
}

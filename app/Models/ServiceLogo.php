<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceLogo extends Model
{
    use HasFactory;

    protected $table = 'service_logos';

    protected $fillable = [
        'service_id',
        'type',
        'status',
        'priority',
        'logo_elements',
        'products_description',
        'long_term_goals',
        'logo_reason',
        'desired_feelings',
        'main_competitors',
        'competitors_differentials',
        'target_audience',
        'preferred_style',
        'preferred_colors',
        'colors_to_avoid',
        'inspiring_logos',
        'inspiring_logos_observations',
        'typography_style',
        'reference_file_path',
        'favicon',
        'colored',
        'white',
        'black_white',
        'brand_identity',
        'vectorized',
        'logo_file',
        'replace_company_logos',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the service that owns the logo details
     */
    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Count filled fields in the briefing form
     */
    public function countFilledFields()
    {
        $fields = [
            'logo_elements',
            'products_description',
            'long_term_goals',
            'logo_reason',
            'desired_feelings',
            'main_competitors',
            'competitors_differentials',
            'target_audience',
            'preferred_style',
            'preferred_colors',
            'colors_to_avoid',
            'inspiring_logos',
            'inspiring_logos_observations',
            'typography_style',
            'reference_file_path',
        ];

        $count = 0;
        foreach ($fields as $field) {
            if (!empty($this->{$field})) {
                $count++;
            }
        }

        return $count;
    }
}

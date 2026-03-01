<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceArtFile extends Model
{
    use HasFactory;

    protected $table = 'service_art_files';

    protected $fillable = [
        'service_art_id',
        'file',
        'type_file',
        'type',
        'privacy',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the service art that owns this file
     */
    public function serviceArt()
    {
        return $this->belongsTo(ServiceArt::class);
    }
}

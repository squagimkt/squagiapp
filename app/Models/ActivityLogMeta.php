<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLogMeta extends Model
{
    protected $table = 'activity_log_metas';
    
    protected $fillable = [
        'activity_log_id',
        'key',
        'value',
    ];

    public $timestamps = false;

    public function activityLog(): BelongsTo
    {
        return $this->belongsTo(ActivityLog::class);
    }
}

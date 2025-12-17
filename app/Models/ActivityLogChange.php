<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLogChange extends Model
{
    protected $table = 'activity_log_changes';
    
    protected $fillable = [
        'activity_log_id',
        'field_name',
        'old_value',
        'new_value',
    ];

    public $timestamps = false;

    public function activityLog(): BelongsTo
    {
        return $this->belongsTo(ActivityLog::class);
    }
}

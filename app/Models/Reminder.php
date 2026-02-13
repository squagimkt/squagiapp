<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reminder extends Model
{
    protected $fillable = [
        'description',
        'reminder_datetime',
        'sent',
        'user_id',
        'lead_id',
        'company_id',
    ];

    protected $casts = [
        'reminder_datetime' => 'datetime',
        'sent' => 'boolean',
    ];

    /**
     * Get the user that owns the reminder.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the lead that owns the reminder.
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * Get the company that owns the reminder.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}

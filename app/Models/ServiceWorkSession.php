<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceWorkSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id',
        'collaborator_id',
        'created_at',
        'completed_at',
        'hours_worked',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'completed_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the service this work session belongs to
     */
    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Get the collaborator (designer) who worked on this session
     */
    public function collaborator()
    {
        return $this->belongsTo(User::class, 'collaborator_id');
    }

    /**
     * Calculate duration in minutes
     */
    public function getDurationMinutesAttribute()
    {
        if (!$this->completed_at) {
            return null;
        }

        return abs($this->completed_at->diffInMinutes($this->created_at));
    }

    /**
     * Calculate duration formatted as human-readable string
     */
    public function getFormattedDurationAttribute()
    {
        $minutes = $this->duration_minutes;

        if ($minutes === null) {
            return 'Em progresso...';
        }

        $hours = floor($minutes / 60);
        $mins = $minutes % 60;

        if ($hours > 0) {
            return "{$hours}h {$mins}m";
        }

        return "{$mins}m";
    }

    /**
     * Calculate and return hours_worked in format "HH:MM"
     */
    public function calculateHoursWorked()
    {
        if (!$this->completed_at) {
            return null;
        }

        $totalMinutes = abs($this->completed_at->diffInMinutes($this->created_at));
        $hours = intval($totalMinutes / 60);
        $minutes = $totalMinutes % 60;

        return sprintf('%d:%02d', $hours, $minutes);
    }
}

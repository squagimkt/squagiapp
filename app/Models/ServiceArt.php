<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceArt extends Model
{
    use HasFactory;

    protected $table = 'service_arts';

    protected $fillable = [
        'service_id',
        'title',
        'unit',
        'width',
        'height',
        'description',
        'description_type',
        'description_feed',
        'reference_file',
        'audio_file',
        'feed_file',
        'story_file',
        'custom_file',
        'type',
        'status',
        'priority',
        'for_graphic_printing',
        'art_quantity',
        'printing_type',
        'template_file',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the service that owns the art details
     */
    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Get all files for this art
     */
    public function files()
    {
        return $this->hasMany(ServiceArtFile::class);
    }

    /**
     * Count filled fields in the briefing form
     */
    public function countFilledFields()
    {
        $fields = [
            'title',
            'width',
            'height',
            'description',
            'reference_file',
        ];

        $count = 0;
        foreach ($fields as $field) {
            if (!empty($this->{$field})) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Get last work session for this service
     */
    public function getLastWorkSession()
    {
        if (!$this->service) {
            return null;
        }

        return $this->service->workSessions()
            ->whereNotNull('completed_at')
            ->orderBy('completed_at', 'desc')
            ->first();
    }

    /**
     * Get total hours worked from all work sessions
     * Returns formatted string like "24:30" or "5:45"
     */
    public function calculateTotalHoursWorked()
    {
        if (!$this->service) {
            return '0:00';
        }

        $totalMinutes = 0;
        $sessions = $this->service->workSessions()->whereNotNull('completed_at')->get();
        
        if ($sessions && count($sessions) > 0) {
            foreach ($sessions as $session) {
                if ($session->hours_worked) {
                    // Parse the hours_worked format "HH:MM" into minutes
                    list($hours, $minutes) = explode(':', $session->hours_worked);
                    $sessionMinutes = (intval($hours) * 60) + intval($minutes);
                    $totalMinutes += $sessionMinutes;
                }
            }
        }

        // Convert total minutes to hours and minutes
        $hours = intval($totalMinutes / 60);
        $minutes = $totalMinutes % 60;

        // Format as "HH:MM"
        return sprintf('%d:%02d', $hours, $minutes);
    }
}

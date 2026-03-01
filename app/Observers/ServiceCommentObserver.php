<?php

namespace App\Observers;

use App\Models\ServiceComment;
use Illuminate\Support\Facades\Storage;

class ServiceCommentObserver
{
    /**
     * Handle the ServiceComment "deleting" event.
     * Clean up audio file before deletion
     */
    public function deleting(ServiceComment $serviceComment): void
    {
        if (empty($serviceComment->audio_path)) {
            return;
        }

        $path = $serviceComment->audio_path;

        if (Storage::disk('public')->exists($path)) {
            try {
                Storage::disk('public')->delete($path);
                \Log::info('ServiceComment audio file deleted from storage', [
                    'service_comment_id' => $serviceComment->id,
                    'service_id' => $serviceComment->service_id,
                    'path' => $path,
                ]);
            } catch (\Exception $e) {
                \Log::warning('Failed to delete ServiceComment audio file from storage', [
                    'service_comment_id' => $serviceComment->id,
                    'service_id' => $serviceComment->service_id,
                    'path' => $path,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Handle the ServiceComment "deleted" event.
     */
    public function deleted(ServiceComment $serviceComment): void
    {
        //
    }
}

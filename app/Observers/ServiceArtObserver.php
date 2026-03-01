<?php

namespace App\Observers;

use App\Models\ServiceArt;
use Illuminate\Support\Facades\Storage;

class ServiceArtObserver
{
    /**
     * Handle the ServiceArt "deleting" event.
     * Clean up storage files before deletion
     */
    public function deleting(ServiceArt $serviceArt): void
    {
        // Files to clean up from storage
        $fileFields = [
            'reference_file',
            'audio_file',
            'template_file',
        ];

        foreach ($fileFields as $field) {
            if (!empty($serviceArt->$field)) {
                $path = $serviceArt->$field;

                if (Storage::disk('public')->exists($path)) {
                    try {
                        Storage::disk('public')->delete($path);
                        \Log::info('ServiceArt file deleted from storage', [
                            'service_art_id' => $serviceArt->id,
                            'service_id' => $serviceArt->service_id,
                            'field' => $field,
                            'path' => $path,
                        ]);
                    } catch (\Exception $e) {
                        \Log::warning('Failed to delete ServiceArt file from storage', [
                            'service_art_id' => $serviceArt->id,
                            'service_id' => $serviceArt->service_id,
                            'field' => $field,
                            'path' => $path,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Handle the ServiceArt "deleted" event.
     */
    public function deleted(ServiceArt $serviceArt): void
    {
        //
    }
}

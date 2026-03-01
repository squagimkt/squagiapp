<?php

namespace App\Observers;

use App\Models\ServiceArtFile;
use Illuminate\Support\Facades\Storage;

class ServiceArtFileObserver
{
    /**
     * Handle the ServiceArtFile "deleting" event.
     * Clean up storage files (single or JSON array) before deletion
     */
    public function deleting(ServiceArtFile $serviceArtFile): void
    {
        if (empty($serviceArtFile->file)) {
            return;
        }

        $filePaths = [];
        $fieldValue = $serviceArtFile->file;

        // Handle JSON array paths (multiple files per record)
        if (is_string($fieldValue)) {
            try {
                $decoded = json_decode($fieldValue, true);
                if (is_array($decoded)) {
                    $filePaths = $decoded;
                } else {
                    $filePaths = [$fieldValue];
                }
            } catch (\Exception $e) {
                $filePaths = [$fieldValue];
            }
        } else {
            $filePaths = [$fieldValue];
        }

        // Delete each file from storage
        foreach ($filePaths as $path) {
            if (!empty($path) && Storage::disk('public')->exists($path)) {
                try {
                    Storage::disk('public')->delete($path);
                    \Log::info('ServiceArtFile deleted from storage', [
                        'service_art_file_id' => $serviceArtFile->id,
                        'service_art_id' => $serviceArtFile->service_art_id,
                        'path' => $path,
                    ]);
                } catch (\Exception $e) {
                    \Log::warning('Failed to delete ServiceArtFile from storage', [
                        'service_art_file_id' => $serviceArtFile->id,
                        'service_art_id' => $serviceArtFile->service_art_id,
                        'path' => $path,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * Handle the ServiceArtFile "deleted" event.
     */
    public function deleted(ServiceArtFile $serviceArtFile): void
    {
        //
    }
}

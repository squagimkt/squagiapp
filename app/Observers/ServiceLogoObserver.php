<?php

namespace App\Observers;

use App\Models\ServiceLogo;
use Illuminate\Support\Facades\Storage;

class ServiceLogoObserver
{
    /**
     * Handle the ServiceLogo "deleting" event.
     * Clean up storage files before deletion
     */
    public function deleting(ServiceLogo $serviceLogo): void
    {
        // Files to clean up from storage
        $fileFields = [
            'favicon',
            'colored',
            'white',
            'black_white',
            'brand_identity',
            'vectorized',
            'logo_file',
            'reference_file_path',
        ];

        foreach ($fileFields as $field) {
            if (!empty($serviceLogo->$field)) {
                $filePaths = [];
                $fieldValue = $serviceLogo->$field;

                // Handle JSON array paths (for reference_file_path mostly)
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
                            \Log::info('ServiceLogo file deleted from storage', [
                                'service_logo_id' => $serviceLogo->id,
                                'field' => $field,
                                'path' => $path,
                            ]);
                        } catch (\Exception $e) {
                            \Log::warning('Failed to delete ServiceLogo file from storage', [
                                'service_logo_id' => $serviceLogo->id,
                                'field' => $field,
                                'path' => $path,
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }
                }
            }
        }
    }

    /**
     * Handle the ServiceLogo "deleted" event.
     */
    public function deleted(ServiceLogo $serviceLogo): void
    {
        //
    }
}

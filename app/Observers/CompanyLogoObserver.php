<?php

namespace App\Observers;

use App\Models\CompanyLogo;
use Illuminate\Support\Facades\Storage;

class CompanyLogoObserver
{
    /**
     * Handle the CompanyLogo "deleting" event.
     * Clean up storage files before deletion
     */
    public function deleting(CompanyLogo $companyLogo): void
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
        ];

        foreach ($fileFields as $field) {
            if (!empty($companyLogo->$field)) {
                $path = $companyLogo->$field;

                if (Storage::disk('public')->exists($path)) {
                    try {
                        Storage::disk('public')->delete($path);
                        \Log::info('CompanyLogo file deleted from storage', [
                            'company_logo_id' => $companyLogo->id,
                            'company_id' => $companyLogo->company_id,
                            'field' => $field,
                            'path' => $path,
                        ]);
                    } catch (\Exception $e) {
                        \Log::warning('Failed to delete CompanyLogo file from storage', [
                            'company_logo_id' => $companyLogo->id,
                            'company_id' => $companyLogo->company_id,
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
     * Handle the CompanyLogo "deleted" event.
     */
    public function deleted(CompanyLogo $companyLogo): void
    {
        //
    }
}

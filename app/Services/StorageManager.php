<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class StorageManager
{
    /**
     * Base directory for all services
     */
    private const SERVICE_BASE_PATH = 'service';
    private const REFERENCE_DIR = 'reference';
    private const COMPANY_LOGO_BASE_PATH = 'logotipo';

    /**
     * Get base path for a service
     */
    public function getServiceBasePath(int $serviceId): string
    {
        return self::SERVICE_BASE_PATH . "/{$serviceId}";
    }

    /**
     * Get path for reference files
     */
    public function getReferencePath(int $serviceId): string
    {
        return self::SERVICE_BASE_PATH . "/{$serviceId}/" . self::REFERENCE_DIR;
    }

    /**
     * Get path for final files (root of service directory)
     */
    public function getFinalPath(int $serviceId): string
    {
        return self::SERVICE_BASE_PATH . "/{$serviceId}";
    }

    /**
     * Get company logo path
     */
    public function getCompanyLogoPath(int $companyId): string
    {
        return self::COMPANY_LOGO_BASE_PATH . "/{$companyId}";
    }

    /**
     * Ensure service directories exist
     */
    public function ensureServiceDirectories(int $serviceId): void
    {
        $basePath = $this->getServiceBasePath($serviceId);
        $referencePath = $this->getReferencePath($serviceId);

        // Create base and reference directories
        if (!Storage::disk('public')->exists($basePath)) {
            Storage::disk('public')->makeDirectory($basePath);
        }

        if (!Storage::disk('public')->exists($referencePath)) {
            Storage::disk('public')->makeDirectory($referencePath);
        }

        Log::info('Service directories ensured', [
            'service_id' => $serviceId,
            'base_path' => $basePath,
            'reference_path' => $referencePath,
        ]);
    }

    /**
     * Ensure company logo directory exists
     */
    public function ensureCompanyLogoDirectory(int $companyId): void
    {
        $logoPath = $this->getCompanyLogoPath($companyId);

        if (!Storage::disk('public')->exists($logoPath)) {
            Storage::disk('public')->makeDirectory($logoPath);
        }

        Log::info('Company logo directory ensured', [
            'company_id' => $companyId,
            'path' => $logoPath,
        ]);
    }

    /**
     * Store a reference file - preserves original extension for design files (CDR, PSD, AI, etc)
     */
    public function storeReferenceFile($file, int $serviceId): ?string
    {
        try {
            $this->ensureServiceDirectories($serviceId);
            $referencePath = $this->getReferencePath($serviceId);
            
            // Preserve original extension for design files (CDR, PSD, AI, etc)
            $originalName = $file->getClientOriginalName();
            $extension = strtolower($file->getClientOriginalExtension());
            
            // Store with original name if it's a design file format
            $designFileFormats = ['cdr', 'psd', 'ai', 'pdf', 'eps', 'svg'];
            if (in_array($extension, $designFileFormats)) {
                // Use storeAs to preserve original filename
                $filePath = $file->storeAs($referencePath, $originalName, 'public');
                Log::info('Design reference file stored with original name', [
                    'service_id' => $serviceId,
                    'original_name' => $originalName,
                    'path' => $filePath,
                    'extension' => $extension,
                ]);
            } else {
                // Regular files: let Laravel handle the storage
                $filePath = $file->store($referencePath, 'public');
                Log::info('Reference file stored', [
                    'service_id' => $serviceId,
                    'path' => $filePath,
                ]);
            }

            return $filePath;
        } catch (\Exception $e) {
            Log::error('Error storing reference file', [
                'service_id' => $serviceId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Store a final file - with original extension preservation for design files (CDR, PSD, AI, etc)
     */
    public function storeFinalFile($file, int $serviceId): ?string
    {
        try {
            $this->ensureServiceDirectories($serviceId);
            $finalPath = $this->getFinalPath($serviceId);
            
            // Preserve original extension for design files (CDR, PSD, AI, etc)
            // Don't let Laravel auto-set a different extension
            $originalName = $file->getClientOriginalName();
            $extension = strtolower($file->getClientOriginalExtension());
            
            // Store with original name if it's a design file format
            $designFileFormats = ['cdr', 'psd', 'ai', 'pdf', 'eps', 'svg'];
            if (in_array($extension, $designFileFormats)) {
                // Use putFileAs to preserve original filename
                $filePath = $file->storeAs($finalPath, $originalName, 'public');
                Log::info('Design file stored with original name', [
                    'service_id' => $serviceId,
                    'original_name' => $originalName,
                    'path' => $filePath,
                    'extension' => $extension,
                ]);
            } else {
                // Regular files: let Laravel handle the storage
                $filePath = $file->store($finalPath, 'public');
                Log::info('Regular file stored', [
                    'service_id' => $serviceId,
                    'path' => $filePath,
                ]);
            }
            
            return $filePath;
        } catch (\Exception $e) {
            Log::error('Error storing final file', [
                'service_id' => $serviceId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Copy final files to company logo directory (keeps originals in service directory)
     */
    public function moveToCompanyLogoWithSymlink(int $serviceId, int $companyId, array $fileFields): bool
    {
        try {
            $this->ensureCompanyLogoDirectory($companyId);
            
            $servicePath = $this->getServiceBasePath($serviceId);
            $companyLogoPath = $this->getCompanyLogoPath($companyId);
            
            $disk = Storage::disk('public');
            $copiedFiles = [];

            // Copy all specified files to company logo directory
            foreach ($fileFields as $filePath => $fieldName) {
                // Extract just the filename from the full path
                $fileName = basename($filePath);
                $sourcePath = "{$servicePath}/{$fileName}";
                $destPath = "{$companyLogoPath}/{$fileName}";
                
                // Check if file exists and copy it
                if ($disk->exists($sourcePath)) {
                    $disk->copy($sourcePath, $destPath);
                    $copiedFiles[$fileName] = $destPath;
                    
                    Log::info('File copied to company logo directory', [
                        'from' => $sourcePath,
                        'to' => $destPath,
                        'service_id' => $serviceId,
                        'company_id' => $companyId,
                    ]);
                } else {
                    Log::warning('Source file not found for copying', [
                        'source' => $sourcePath,
                        'service_id' => $serviceId,
                    ]);
                }
            }

            if (!empty($copiedFiles)) {
                Log::info('Files copied to company logo directory', [
                    'service_id' => $serviceId,
                    'company_id' => $companyId,
                    'files_copied' => $copiedFiles,
                ]);

                return true;
            }

            return false;
        } catch (\Exception $e) {
            Log::error('Error copying files to company logo', [
                'service_id' => $serviceId,
                'company_id' => $companyId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return false;
        }
    }

    /**
     * Create symlink from service directory to company logo directory
     */
    public function createSymlink(int $serviceId, int $companyId): bool
    {
        try {
            $servicePath = $this->getServiceBasePath($serviceId);
            $companyLogoPath = $this->getCompanyLogoPath($companyId);

            // Get absolute paths
            $storagePath = storage_path('app/public');
            $serviceLinkPath = "{$storagePath}/{$servicePath}";
            $companyLogoAbsPath = "{$storagePath}/{$companyLogoPath}";

            // Ensure paths use forward slashes for consistency
            $serviceLinkPath = str_replace('\\', '/', $serviceLinkPath);
            $companyLogoAbsPath = str_replace('\\', '/', $companyLogoAbsPath);

            \Log::info('Creating symlink', [
                'from' => $serviceLinkPath,
                'to' => $companyLogoAbsPath,
                'service_id' => $serviceId,
                'company_id' => $companyId,
                'os' => php_uname('s'),
            ]);

            $success = false;

            // Create symlink (Windows or Unix compatible)
            if (strtoupper(substr(php_uname('s'), 0, 3)) === 'WIN') {
                // Windows: use mklink /D
                $cmd = "mklink /D \"{$serviceLinkPath}\" \"{$companyLogoAbsPath}\"";
                exec($cmd, $output, $returnVar);
                $success = $returnVar === 0;
                
                \Log::info('Windows symlink command executed', [
                    'command' => $cmd,
                    'return_var' => $returnVar,
                    'output' => $output,
                ]);
            } else {
                // Unix/Linux: use ln -s
                $cmd = "ln -s \"{$companyLogoAbsPath}\" \"{$serviceLinkPath}\"";
                exec($cmd, $output, $returnVar);
                $success = $returnVar === 0;
                
                \Log::info('Unix symlink command executed', [
                    'command' => $cmd,
                    'return_var' => $returnVar,
                    'output' => $output,
                ]);
            }

            if ($success) {
                Log::info('Symlink created successfully', [
                    'from' => $servicePath,
                    'to' => $companyLogoPath,
                    'service_id' => $serviceId,
                    'company_id' => $companyId,
                ]);
            } else {
                Log::error('Symlink creation failed', [
                    'from' => $servicePath,
                    'to' => $companyLogoPath,
                    'service_id' => $serviceId,
                    'company_id' => $companyId,
                ]);
            }

            return $success;
        } catch (\Exception $e) {
            Log::error('Error creating symlink', [
                'service_id' => $serviceId,
                'company_id' => $companyId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return false;
        }
    }

    /**
     * Delete service directory
     */
    public function deleteServiceDirectory(int $serviceId): bool
    {
        try {
            $servicePath = $this->getServiceBasePath($serviceId);
            
            if (Storage::disk('public')->exists($servicePath)) {
                Storage::disk('public')->deleteDirectory($servicePath);
                
                Log::info('Service directory deleted', [
                    'service_id' => $serviceId,
                    'path' => $servicePath,
                ]);

                return true;
            }

            return false;
        } catch (\Exception $e) {
            Log::error('Error deleting service directory', [
                'service_id' => $serviceId,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Delete reference file
     */
    public function deleteReferenceFile(string $filePath): bool
    {
        try {
            if (Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
                
                Log::info('Reference file deleted', ['path' => $filePath]);
                return true;
            }

            return false;
        } catch (\Exception $e) {
            Log::error('Error deleting reference file', [
                'path' => $filePath,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Delete final file
     */
    public function deleteFinalFile(string $filePath): bool
    {
        return $this->deleteReferenceFile($filePath);
    }

    /**
     * Get all reference files for a service
     */
    public function getReferenceFiles(int $serviceId): array
    {
        try {
            $referencePath = $this->getReferencePath($serviceId);
            
            if (!Storage::disk('public')->exists($referencePath)) {
                return [];
            }

            $files = Storage::disk('public')->files($referencePath);
            
            return array_map(fn($file) => str_replace('\\', '/', $file), $files);
        } catch (\Exception $e) {
            Log::error('Error getting reference files', [
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Get all final files for a service (excluding reference directory)
     */
    public function getFinalFiles(int $serviceId): array
    {
        try {
            $servicePath = $this->getServiceBasePath($serviceId);
            
            if (!Storage::disk('public')->exists($servicePath)) {
                return [];
            }

            $allFiles = Storage::disk('public')->files($servicePath);
            
            // Filter out files in the reference subdirectory
            $finalFiles = array_filter($allFiles, function($file) {
                return strpos($file, '/reference/') === false;
            });
            
            return array_map(fn($file) => str_replace('\\', '/', $file), $finalFiles);
        } catch (\Exception $e) {
            Log::error('Error getting final files', [
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }
}

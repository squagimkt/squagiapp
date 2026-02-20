<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyLogo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class CompanyLogoController extends Controller
{
    /**
     * Show the form for managing logos
     */
    public function index(Company $company)
    {
        $logo = $company->logo()->first() ?? null;
        
        return Inertia::render('admin/company/logos/index', [
            'company' => $company,
            'logo' => $logo,
        ]);
    }

    /**
     * Store or update logo files
     */
    public function store(Request $request, Company $company)
    {
        Log::info('=== LOGO STORE REQUEST ===', [
            'company_id' => $company->id,
            'is_json' => $request->wantsJson(),
            'expect_json' => $request->expectsJson(),
            'content_type' => $request->header('content-type'),
            'files' => array_keys($request->files->all()),
        ]);

        // First, check which files were sent
        $submittedFiles = [];
        foreach (['favicon', 'colorida', 'branca', 'preto_branco', 'identidade_logo', 'vetorizada', 'arquivo_logo'] as $field) {
            if ($request->hasFile($field)) {
                $submittedFiles[$field] = $request->file($field)->getClientOriginalName();
            }
        }

        Log::info('Submitted files:', $submittedFiles);

        // No file size validation errors - just check if files exist
        $validated = $request->validate([
            'favicon' => 'nullable|file',
            'colorida' => 'nullable|file',
            'branca' => 'nullable|file',
            'preto_branco' => 'nullable|file',
            'identidade_logo' => 'nullable|file',
            'vetorizada' => 'nullable|file',
            'arquivo_logo' => 'nullable|file',
        ]);

        // Additional validation for specific file types by extension
        $validations = [
            'favicon' => ['png', 'jpg', 'jpeg', 'webp', 'svg'],
            'colorida' => ['png', 'jpg', 'jpeg', 'webp'],
            'branca' => ['png', 'jpg', 'jpeg', 'webp'],
            'preto_branco' => ['png', 'jpg', 'jpeg', 'webp'],
            'identidade_logo' => ['pdf', 'png', 'jpg', 'jpeg', 'webp'],
            'vetorizada' => ['pdf'],
            'arquivo_logo' => ['cdr', 'psd', 'ai'],
        ];

        foreach ($validations as $field => $allowedExtensions) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $extension = strtolower($file->getClientOriginalExtension());
                
                Log::info("File validation for {$field}: {$extension}", ['allowed' => $allowedExtensions]);
                
                if (!in_array($extension, $allowedExtensions)) {
                    $errorMsg = "❌ Tipo de arquivo inválido! Arquivo: '{$file->getClientOriginalName()}' | Extensões aceitas: " . strtoupper(implode(', ', $allowedExtensions)) . " | Extensão recebida: " . strtoupper($extension);
                    
                    Log::error("Extension validation failed for {$field}", ['extension' => $extension, 'allowed' => $allowedExtensions]);
                    
                    return response()->json(['error' => $errorMsg, 'field' => $field], 422);
                }

                // Check file size
                $maxSizes = [
                    'favicon' => 1 * 1024 * 1024 * 1024,        // 1 GB
                    'colorida' => 1 * 1024 * 1024 * 1024,       // 1 GB
                    'branca' => 1 * 1024 * 1024 * 1024,         // 1 GB
                    'preto_branco' => 1 * 1024 * 1024 * 1024,   // 1 GB
                    'identidade_logo' => 1 * 1024 * 1024 * 1024, // 1 GB
                    'vetorizada' => 1 * 1024 * 1024 * 1024,     // 1 GB
                    'arquivo_logo' => 1 * 1024 * 1024 * 1024,   // 1 GB
                ];

                $fileSizeKB = $file->getSize() / 1024 / 1024; // Em MB
                $maxSizeMB = $maxSizes[$field] / 1024 / 1024; // Em MB

                if ($file->getSize() > $maxSizes[$field]) {
                    $errorMsg = "⚠️ Arquivo muito grande! Nome: '{$file->getClientOriginalName()}' | Tamanho máximo permitido: " . round($maxSizeMB, 0) . " MB | Seu arquivo: " . round($fileSizeKB, 2) . " MB";
                    
                    Log::error("File size validation failed for {$field}", [
                        'filename' => $file->getClientOriginalName(),
                        'actual_bytes' => $file->getSize(),
                        'max_bytes' => $maxSizes[$field],
                        'actual_mb' => round($fileSizeKB, 2),
                        'max_mb' => round($maxSizeMB, 0),
                    ]);
                    
                    return response()->json(['error' => $errorMsg, 'field' => $field], 422);
                }
            }
        }

        // Check if at least one file is provided
        $hasFiles = collect(['favicon', 'colorida', 'branca', 'preto_branco', 'identidade_logo', 'vetorizada', 'arquivo_logo'])
            ->some(fn($field) => $request->hasFile($field));

        if (!$hasFiles) {
            Log::warning('No files provided');
            return response()->json(['error' => 'Nenhum arquivo foi selecionado'], 422);
        }

        // Get or create logo record
        $logo = $company->logo()->firstOrCreate(['company_id' => $company->id]);

        // Process each file
        foreach (['favicon', 'colorida', 'branca', 'preto_branco', 'identidade_logo', 'vetorizada', 'arquivo_logo'] as $field) {
            if ($request->hasFile($field)) {
                // Delete old file if exists
                if ($logo->$field && Storage::disk('public')->exists($logo->$field)) {
                    Log::info("Deleting old file for {$field}: {$logo->$field}");
                    Storage::disk('public')->delete($logo->$field);
                }

                // Store new file in logotipo/{company_id} folder
                $file = $request->file($field);
                
                Log::info("Processing file upload for {$field}", [
                    'original_name' => $file->getClientOriginalName(),
                    'original_extension' => $file->getClientOriginalExtension(),
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ]);

                // Store with original extension preserved
                $originalExtension = $file->getClientOriginalExtension();
                $filename = time() . '_' . uniqid() . '.' . $originalExtension;
                $path = $file->storeAs("logotipo/{$company->id}", $filename, 'public');
                
                Log::info("File stored successfully for {$field}", [
                    'stored_path' => $path,
                    'stored_filename' => $filename,
                    'stored_extension' => pathinfo($path, PATHINFO_EXTENSION),
                ]);
                
                $logo->$field = $path;
            }
        }

        $logo->save();

        Log::info('Logo saved successfully', ['logo_id' => $logo->id]);

        // Always return JSON for this endpoint
        return response()->json([
            'success' => true,
            'message' => 'Logotipos atualizados com sucesso!',
            'logo' => $logo,
        ], 200);
    }

    /**
     * Delete a specific logo file
     */
    public function deleteFile(Request $request, Company $company)
    {
        $field = $request->input('field');
        
        // Validate field name
        $allowed_fields = ['favicon', 'colorida', 'branca', 'preto_branco', 'identidade_logo', 'vetorizada', 'arquivo_logo'];
        if (!in_array($field, $allowed_fields)) {
            return response()->json(['error' => 'Campo inválido'], 422);
        }

        $logo = $company->logo()->first();
        
        if (!$logo) {
            return response()->json(['error' => 'Logotipo não encontrado'], 404);
        }

        // Delete file
        if ($logo->$field && Storage::disk('public')->exists($logo->$field)) {
            Storage::disk('public')->delete($logo->$field);
        }

        $logo->$field = null;
        $logo->save();

        return response()->json([
            'success' => true,
            'message' => 'Arquivo removido com sucesso!'
        ]);
    }
}

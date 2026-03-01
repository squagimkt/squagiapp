<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceArt;
use App\Models\ServiceArtFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ServiceArtFileController extends Controller
{
    /**
     * Store a newly created file in storage
     */
    public function store(Request $request, ServiceArt $serviceArt)
    {
        $request->validate([
            'file' => 'required|file|mimes:pdf,cdr,ai,png,jpg,jpeg,gif,svg,psd,eps|max:102400', // 100MB max
            'type_file' => 'required|string|in:pdf,cdr,ai,png,jpg,jpeg,gif,svg,psd,eps',
        ]);

        try {
            // Create directory if not exists
            if (!Storage::disk('public')->exists('service-art-files')) {
                Storage::disk('public')->makeDirectory('service-art-files');
            }

            // Store file
            $file = $request->file('file');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('service-art-files', $filename, 'public');

            // Create database record
            $serviceArtFile = ServiceArtFile::create([
                'service_art_id' => $serviceArt->id,
                'file' => $path,
                'type_file' => $request->input('type_file'),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Arquivo enviado com sucesso!',
                'file' => $serviceArtFile,
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao enviar arquivo: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all files for a specific service art
     */
    public function getFilesByServiceArt(ServiceArt $serviceArt)
    {
        try {
            $files = $serviceArt->files()->orderBy('created_at', 'desc')->get();

            return response()->json([
                'success' => true,
                'files' => $files,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao buscar arquivos: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified file from storage
     */
    public function destroy(ServiceArtFile $serviceArtFile)
    {
        try {
            // Delete file from storage
            if ($serviceArtFile->file && Storage::disk('public')->exists($serviceArtFile->file)) {
                Storage::disk('public')->delete($serviceArtFile->file);
            }

            // Delete database record
            $serviceArtFile->delete();

            return response()->json([
                'success' => true,
                'message' => 'Arquivo deletado com sucesso!',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao deletar arquivo: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Download a specific file
     */
    public function download(ServiceArtFile $serviceArtFile)
    {
        try {
            if (!Storage::disk('public')->exists($serviceArtFile->file)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Arquivo não encontrado!',
                ], 404);
            }

            return Storage::disk('public')->download($serviceArtFile->file);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao baixar arquivo: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update privacy setting for a specific file
     */
    public function updatePrivacy(Request $request, ServiceArtFile $serviceArtFile)
    {
        try {
            $request->validate([
                'privacy' => 'required|boolean',
            ]);

            $serviceArtFile->update([
                'privacy' => $request->input('privacy'),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Privacidade atualizada com sucesso!',
                'file' => $serviceArtFile,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao atualizar privacidade: ' . $e->getMessage(),
            ], 500);
        }
    }
}

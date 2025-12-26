<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware para servir assets comprimidos (Gzip/Brotli)
 * 
 * Verifica quais algoritmos de compressão o cliente suporta
 * e serve a versão mais otimizada disponível
 */
class CompressedAssets
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Apenas aplicar a assets (CSS, JS, etc)
        if ($this->isAsset($request->path())) {
            // Verificar quais algoritmos o cliente suporta
            $acceptEncoding = $request->header('Accept-Encoding', '');
            
            // Brotli é melhor, mas menos compatível
            if (strpos($acceptEncoding, 'br') !== false) {
                // Cliente suporta Brotli
                $response->header('Content-Encoding', 'br');
                $response->header('Vary', 'Accept-Encoding');
            } elseif (strpos($acceptEncoding, 'gzip') !== false) {
                // Cliente suporta Gzip
                $response->header('Content-Encoding', 'gzip');
                $response->header('Vary', 'Accept-Encoding');
            }

            // Adicionar cache headers para assets
            $response->header('Cache-Control', 'public, max-age=31536000, immutable');
            $response->header('Expires', gmdate('D, d M Y H:i:s', time() + 31536000) . ' GMT');
        }

        return $response;
    }

    /**
     * Verificar se é um asset (CSS, JS, fonts, images)
     */
    private function isAsset(string $path): bool
    {
        $assetExtensions = [
            'js', 'css', 'woff', 'woff2', 'ttf', 'eot',
            'svg', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'ico'
        ];

        foreach ($assetExtensions as $ext) {
            if (str_ends_with($path, '.' . $ext) || str_ends_with($path, '.' . $ext . '.gz') || str_ends_with($path, '.' . $ext . '.br')) {
                return true;
            }
        }

        return false;
    }
}

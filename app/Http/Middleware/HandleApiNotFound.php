<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware para converter erros 404 em resposta JSON para rotas de API
 * Deve ser registrado no topo do grupo de rotas de API
 */
class HandleApiNotFound
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Se a resposta for 404 e é uma requisição de API, retornar JSON
        if ($response->getStatusCode() === 404 && $request->expectsJson()) {
            return response()->json([
                'error' => 'Not Found',
                'message' => 'The requested resource was not found.',
                'path' => $request->path()
            ], 404);
        }

        return $response;
    }
}

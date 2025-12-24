<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureJsonResponse
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Force JSON response for API routes and AJAX requests
        if ($request->wantsJson() || $request->isJson() || str_starts_with($request->path(), 'admin/webhooks')) {
            $request->headers->set('Accept', 'application/json');
        }

        $response = $next($request);

        // If JSON was requested but HTML was returned (error), try to convert
        if (
            ($request->wantsJson() || $request->isJson() || str_starts_with($request->path(), 'admin/webhooks')) &&
            str_contains($response->headers->get('content-type') ?? '', 'text/html')
        ) {
            // This is likely an error response. Log it.
            \Log::warning('HTML response returned for JSON request', [
                'path' => $request->path(),
                'method' => $request->method(),
                'status' => $response->getStatusCode(),
            ]);
        }

        return $response;
    }
}

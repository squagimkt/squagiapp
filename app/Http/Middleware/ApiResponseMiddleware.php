<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApiResponseMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Ensure JSON response
        $response->header('Content-Type', 'application/json');
        $response->header('Access-Control-Allow-Credentials', 'true');

        return $response;
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AuthenticateApi
{
    /**
     * Handle an incoming request.
     * Similar to auth middleware, but returns JSON error instead of redirect for API requests
     */
    public function handle(Request $request, Closure $next)
    {
        \Illuminate\Support\Facades\Log::info('AuthenticateApi - Request received', [
            'path' => $request->path(),
            'method' => $request->method(),
            'is_authenticated' => auth()->check(),
            'user_id' => auth()->id(),
            'has_laravel_session' => isset($_COOKIE['XSRF-TOKEN']),
        ]);

        if (!auth()->check()) {
            \Illuminate\Support\Facades\Log::warning('AuthenticateApi - User not authenticated');
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\ApiToken;
use Illuminate\Support\Facades\Log;

class AuthenticateApiToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        Log::info('AuthenticateApiToken middleware called', [
            'path' => $request->path(),
            'has_token' => !empty($token),
            'token_prefix' => $token ? substr($token, 0, 20) : 'none'
        ]);

        if (!$token) {
            Log::warning('No bearer token provided');
            return response()->json(['error' => 'Unauthorized. Missing API token.'], 401);
        }

        $apiToken = ApiToken::where('token', $token)->first();

        if (!$apiToken) {
            Log::warning('Invalid API token', [
                'token_prefix' => substr($token, 0, 20)
            ]);
            return response()->json(['error' => 'Unauthorized. Invalid API token.'], 401);
        }

        Log::info('API token authenticated successfully', [
            'token_id' => $apiToken->id,
            'user_id' => $apiToken->user_id
        ]);

        // Attach the user from the token to the request
        $request->setUserResolver(function () use ($apiToken) {
            return $apiToken->user;
        });

        return $next($request);
    }
}

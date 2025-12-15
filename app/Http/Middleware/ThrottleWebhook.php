<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Cache\RateLimiter;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;

/**
 * Rate limiting middleware for webhooks
 * 
 * Prevents abuse by limiting webhook requests per IP/payment ID.
 * Default: 100 requests per minute per IP, 10 per hour per payment ID.
 */
class ThrottleWebhook
{
    /**
     * Create a new middleware instance.
     */
    public function __construct(
        private RateLimiter $limiter
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Rate limit by IP address (prevent abuse from single source)
        $ip = $request->ip();
        $ipKey = "webhook:ip:{$ip}";
        
        if ($this->limiter->tooManyAttempts($ipKey, 100, 1)) {
            Log::warning("Webhook rate limit exceeded for IP", ['ip' => $ip]);
            return response()->json([
                'error' => 'Too many requests',
                'message' => 'Rate limit exceeded'
            ], 429);
        }
        
        $this->limiter->hit($ipKey, 60);

        // Rate limit by payment ID (prevent duplicate processing)
        if ($request->has('payment.id')) {
            $paymentId = $request->input('payment.id');
            $paymentKey = "webhook:payment:{$paymentId}";
            
            // Allow 10 webhook calls per payment in 1 hour
            if ($this->limiter->tooManyAttempts($paymentKey, 10, 3600)) {
                Log::warning("Webhook rate limit exceeded for payment", [
                    'payment_id' => $paymentId,
                    'ip' => $ip
                ]);
                
                // Return 200 to clear queue (don't retry)
                return response()->json([
                    'message' => 'Payment already processed',
                    'status' => 'ignored'
                ], 200);
            }
            
            $this->limiter->hit($paymentKey, 3600);
        }


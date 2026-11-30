<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ApiRateLimiter
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Scope rate limits per authenticated user ID or fall back to client IP
        $key = $request->user()
            ? 'api_'.$request->user()->id
            : 'api_'.$request->ip();

        // Allow up to 60 requests per 60-second window
        if (RateLimiter::tooManyAttempts($key, 60)) {
            return response()->json([
                'message' => 'Too many requests. Please slow down.',
            ], 429);
        }

        RateLimiter::hit($key, decaySeconds: 60);

        return $next($request);
    }
}
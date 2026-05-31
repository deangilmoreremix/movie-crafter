<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->header('x-api-token') ?? $request->input('api_token');

        if (!$token) {
            return response()->json([
                'error' => 'API token required',
                'code' => 'TOKEN_MISSING'
            ], 401);
        }

        $apiToken = ApiToken::where('token', $token)->first();

        if (!$apiToken) {
            return response()->json([
                'error' => 'Invalid API token',
                'code' => 'TOKEN_INVALID'
            ], 401);
        }

        // Rate limiting based on token
        $key = 'api_token_' . $apiToken->id;
        if (RateLimiter::tooManyAttempts($key, $apiToken->rate_limit)) {
            return response()->json([
                'error' => 'Rate limit exceeded',
                'code' => 'RATE_LIMITED'
            ], 429);
        }

        RateLimiter::hit($key, 60);

        // Update last used
        $apiToken->update(['last_used_at' => now()]);

        // Set tenant context
        if ($apiToken->tenant_id) {
            $request->headers->set('x-tenant-id', $apiToken->tenant_id);
        }

        $request->attributes->set('api_token', $apiToken);

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ValidateApiKey
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
{
    $apiKey = $request->header('X-OPS-KEY');
    $validKey = config('services.ops_portal.secret_key'); // ✅ not env()

    if (!$apiKey || $apiKey !== $validKey) {
        return response()->json([
            'status' => 'error',
            'message' => 'Unauthorized: Invalid or missing API key'
        ], 401);
    }

    return $next($request);
}
}

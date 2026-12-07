<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRoutingApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('routing.api_token', '');

        if ($expected === '') {
            // Outside local/testing the API must not run without a configured token.
            if (! app()->environment(['local', 'testing'])) {
                return response()->json([
                    'message' => 'Routing API token is not configured.',
                ], 503);
            }

            return $next($request);
        }

        $provided = (string) $request->bearerToken();

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json([
                'message' => 'Unauthorized.',
            ], 401);
        }

        return $next($request);
    }
}

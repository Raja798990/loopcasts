<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only n8n may call the support API: same secret header as the order-paid webhook,
 * compared in constant time. No token configured = the API is closed.
 */
class EnsureN8nToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.n8n.token');
        $given = (string) $request->header('X-LoopCasts-Token', '');

        if ($expected === '' || ! hash_equals($expected, $given)) {
            return response()->json(['error' => 'unauthorized'], 401);
        }

        return $next($request);
    }
}

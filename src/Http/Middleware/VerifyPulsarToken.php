<?php

declare(strict_types=1);

namespace Ramir1\LaravelPulsar\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checks `Authorization: Bearer <token>` against config('pulsar.token').
 * An empty configured token denies every request; a disabled package answers 404.
 */
class VerifyPulsarToken
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('pulsar.enabled', true)) {
            abort(404);
        }

        $expected = config('pulsar.token');
        $given = $request->bearerToken();

        if (! is_string($expected) || $expected === '' || ! is_string($given) || ! hash_equals($expected, $given)) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        return $next($request);
    }
}

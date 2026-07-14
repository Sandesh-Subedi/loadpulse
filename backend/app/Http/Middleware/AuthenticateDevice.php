<?php

namespace App\Http\Middleware;

use App\Models\Truck;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the truck from its device bearer token. Each truck has exactly
 * one token, scoped to ingest only - a leaked token can push pings for one
 * truck, nothing else.
 */
class AuthenticateDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if ($token === null) {
            return response()->json(['message' => 'Device token required.'], 401);
        }

        $truck = Truck::query()->where('api_token', $token)->first();

        if ($truck === null) {
            return response()->json(['message' => 'Invalid device token.'], 401);
        }

        $request->attributes->set('truck', $truck);

        return $next($request);
    }
}

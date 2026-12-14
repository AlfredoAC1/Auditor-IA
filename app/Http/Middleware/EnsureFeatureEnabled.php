<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restrict access to routes controlled by runtime feature flags.
 */
final class EnsureFeatureEnabled
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        if (! (bool) config("features.{$feature}", false)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Este servicio se encuentra deshabilitado temporalmente.',
                ], Response::HTTP_FORBIDDEN);
            }

            abort(Response::HTTP_NOT_FOUND);
        }

        return $next($request);
    }
}

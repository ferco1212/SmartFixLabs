<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictScheduledUsers
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->scheduled_for_deletion_at !== null) {
            // Keep logout available during grace period.
            if ($request->routeIs('logout')) {
                return $next($request);
            }

            // Read-only mode during grace period.
            if (in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Tu cuenta esta programada para eliminacion. Acceso de solo lectura.',
                    ], 403);
                }

                return back()->with(
                    'error',
                    'Accion no permitida. Tu cuenta esta en periodo de gracia antes de su eliminacion y tiene acceso de solo lectura.'
                );
            }
        }

        return $next($request);
    }
}

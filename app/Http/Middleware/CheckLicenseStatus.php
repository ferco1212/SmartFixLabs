<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckLicenseStatus
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // 1. Account status checks
        if ($user->status !== 'active') {
            // Grace period accounts must keep login access in read-only mode.
            if ($user->scheduled_for_deletion_at !== null) {
                return $next($request);
            }

            Auth::logout();
            return redirect()->route('login')->with('error', 'Tu cuenta ha sido suspendida. Contacta a soporte.');
        }

        // 2. Check License Expiration (if not Super Admin)
        if ($user->license_expires_at && \Carbon\Carbon::parse($user->license_expires_at)->isPast()) {
             // Allow access to license renewal page and logout
             if ($request->routeIs('settings.license') || $request->routeIs('settings.license.claim') || $request->routeIs('logout')) {
                 return $next($request);
             }
             
             return redirect()->route('settings.license')->with('error', 'Tu licencia ha expirado. Por favor, renuévala para continuar.');
        }

        return $next($request);
    }
}

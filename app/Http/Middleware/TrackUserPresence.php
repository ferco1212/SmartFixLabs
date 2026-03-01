<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class TrackUserPresence
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!Auth::check()) {
            return $response;
        }

        $user = Auth::user();
        $now = now();

        $routeName = (string) optional($request->route())->getName();
        $section = $this->resolveSection($routeName, $request->path());

        $cacheKey = 'presence:last_touch:' . $user->id;
        $lastTouchTs = (int) Cache::get($cacheKey, 0);
        $shouldTouch = ($now->timestamp - $lastTouchTs) >= 20;

        if (
            $shouldTouch
            || (string) ($user->current_section ?? '') !== $section
            || $user->last_seen_at === null
        ) {
            $user->forceFill([
                'current_section' => $section,
                'last_seen_at' => $now,
            ])->save();

            Cache::put($cacheKey, $now->timestamp, now()->addMinutes(5));
        }

        return $response;
    }

    private function resolveSection(string $routeName, string $path): string
    {
        if (str_starts_with($routeName, 'dashboard')) {
            return 'dashboard';
        }

        if (str_starts_with($routeName, 'reception.')) {
            return 'recepcion';
        }

        if (str_starts_with($routeName, 'repairs.')) {
            return 'reparaciones';
        }

        if (str_starts_with($routeName, 'inventory.')) {
            return 'inventario';
        }

        if (str_starts_with($routeName, 'ecommerce.')) {
            return 'ecommerce';
        }

        if (str_starts_with($routeName, 'quotes.')) {
            return 'cotizaciones';
        }

        if (str_starts_with($routeName, 'settings.')) {
            return 'configuracion';
        }

        if (str_starts_with($routeName, 'admin.')) {
            return 'administracion';
        }

        return $path !== '' ? $path : 'general';
    }
}
